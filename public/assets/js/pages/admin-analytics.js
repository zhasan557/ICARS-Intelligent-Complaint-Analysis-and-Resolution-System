document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('admin-analytics');
  if (!root) return;
  const period = document.getElementById('analytics-period');
  const loading = document.getElementById('analytics-loading');
  const errorBox = document.getElementById('analytics-error');
  const palette = ['#3155a6', '#168a73', '#d88720', '#8954a1', '#d05252', '#3989a8'];
  const escLabel = (value) => String(value ?? '');

  function renderBars(id, rows, unit) {
    const host = document.getElementById(id);
    host.replaceChildren();
    if (!rows.length) { host.textContent = 'No complaint data for this period.'; return; }
    const max = Math.max(1, ...rows.map((row) => row.value));
    rows.forEach((row, index) => {
      const item = document.createElement('div'); item.className = 'analytics-bar-row';
      const label = document.createElement('span'); label.className = 'analytics-bar-label'; label.textContent = escLabel(row.label);
      const track = document.createElement('span'); track.className = 'analytics-bar-track';
      const fill = document.createElement('span'); fill.className = 'analytics-bar-fill';
      fill.style.width = Math.max(row.value > 0 ? 2 : 0, row.value / max * 100) + '%';
      fill.style.backgroundColor = palette[index % palette.length];
      fill.title = `${row.label}: ${row.value} ${unit}`; track.append(fill);
      const value = document.createElement('span'); value.className = 'analytics-bar-value'; value.textContent = String(row.value);
      item.append(label, track, value); host.append(item);
    });
  }

  function renderLines(id, buckets, series, recurring) {
    const host = document.getElementById(id); host.replaceChildren();
    if (!buckets.length || !series.length) { host.textContent = 'No trend data for this period.'; return; }
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg'); svg.setAttribute('viewBox', '0 0 720 260'); svg.setAttribute('role', 'img');
    const title = document.createElementNS(ns, 'title'); title.textContent = recurring ? 'Recurring complaints by category over time' : 'Complaint volume over time'; svg.append(title);
    const left = 42, right = 12, top = 15, bottom = 48, width = 720-left-right, height = 260-top-bottom;
    const max = Math.max(1, ...series.flatMap((s) => s.values));
    for (let tick=0; tick<=4; tick++) {
      const y=top+height-(height*tick/4); const grid=document.createElementNS(ns,'line');
      grid.setAttribute('x1',left); grid.setAttribute('x2',left+width); grid.setAttribute('y1',y); grid.setAttribute('y2',y); grid.setAttribute('class','analytics-grid'); svg.append(grid);
      const label=document.createElementNS(ns,'text'); label.setAttribute('x',left-8); label.setAttribute('y',y+4); label.setAttribute('text-anchor','end'); label.setAttribute('class','analytics-axis-label'); label.textContent=String(Math.round(max*tick/4)); svg.append(label);
    }
    const xAt=(i)=>left+(buckets.length<2?width/2:i*width/(buckets.length-1));
    const yAt=(v)=>top+height-(v/max*height);
    series.forEach((s,si)=>{
      const color=palette[si%palette.length]; const points=s.values.map((v,i)=>`${xAt(i)},${yAt(v)}`).join(' ');
      const line=document.createElementNS(ns,'polyline'); line.setAttribute('points',points); line.setAttribute('fill','none'); line.setAttribute('stroke',color); line.setAttribute('stroke-width','3'); line.setAttribute('stroke-linejoin','round'); svg.append(line);
      s.values.forEach((v,i)=>{ const circle=document.createElementNS(ns,'circle'); circle.setAttribute('cx',xAt(i)); circle.setAttribute('cy',yAt(v)); circle.setAttribute('r','4'); circle.setAttribute('fill',color); const tip=document.createElementNS(ns,'title'); tip.textContent=`${s.name} · ${buckets[i]}: ${v}`; circle.append(tip); svg.append(circle); });
    });
    const stride=Math.max(1,Math.ceil(buckets.length/6));
    buckets.forEach((bucket,i)=>{ if(i%stride!==0 && i!==buckets.length-1) return; const label=document.createElementNS(ns,'text'); label.setAttribute('x',xAt(i)); label.setAttribute('y',top+height+22); label.setAttribute('text-anchor','middle'); label.setAttribute('class','analytics-axis-label'); label.textContent=bucket; svg.append(label); });
    host.append(svg);
    if (recurring) {
      const legend=document.createElement('div'); legend.className='analytics-legend';
      series.forEach((s,i)=>{ const item=document.createElement('span'); const dot=document.createElement('i'); dot.style.backgroundColor=palette[i%palette.length]; item.append(dot,document.createTextNode(s.name)); legend.append(item); }); host.append(legend);
    }
  }

  async function load() {
    errorBox.classList.add('d-none'); loading.classList.remove('d-none'); loading.textContent='Loading analytics…';
    try {
      const {data}=await ICARS.http.get('api/admin/analytics.php?period='+encodeURIComponent(period.value));
      const metrics=data.summary;
      root.querySelector('[data-metric="volume"]').textContent=metrics.volume.toLocaleString();
      root.querySelector('[data-metric="resolved"]').textContent=metrics.resolved.toLocaleString();
      root.querySelector('[data-metric="resolution_rate"]').textContent=metrics.resolution_rate+'%';
      const hours=metrics.average_resolution_hours;
      root.querySelector('[data-metric="average_resolution_hours"]').textContent=hours===null?'—':(hours>=48?(hours/24).toFixed(1)+' days':hours+' hours');
      renderBars('category-distribution',data.categories,'complaints');
      renderBars('priority-distribution',data.priorities,'complaints');
      renderBars('department-workload',data.departments,'open complaints');
      renderLines('volume-trend',data.volume_trend.map(x=>x.bucket),[{name:'Complaints',values:data.volume_trend.map(x=>x.value)}],false);
      const ranked=[...new Set(data.recurring_trends.map(row=>row.category))].map(category=>({category,total:data.recurring_trends.filter(row=>row.category===category).reduce((n,row)=>n+row.value,0)})).sort((a,b)=>b.total-a.total).slice(0,5).map(row=>row.category);
      const buckets=[...new Set(data.recurring_trends.map(row=>row.bucket))];
      const series=ranked.map(category=>({name:category,values:buckets.map(bucket=>data.recurring_trends.find(row=>row.category===category&&row.bucket===bucket)?.value??0)}));
      renderLines('recurring-trends',buckets,series,true);
      loading.textContent=`Updated · ${data.trend_granularity} trend buckets${period.value==='all'?' · trend charts show the latest 24 months':''}`;
    } catch (err) { loading.classList.add('d-none'); errorBox.textContent=err.message||'Analytics could not be loaded.'; errorBox.classList.remove('d-none'); }
  }
  period.addEventListener('change',load);
  load();
});
