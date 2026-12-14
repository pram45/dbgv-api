(() => {
  'use strict';
  const root=document.getElementById('gvo'), data=window.GridVoiceDashboardMock;
  if(!root||!data)return;
  const $=id=>document.getElementById('gvo-'+id), esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmt=n=>new Intl.NumberFormat('en-US').format(n), months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const asOf=new Date(data.asOf+'T00:00:00Z'), startOf=(n)=>new Date(Date.UTC(asOf.getUTCFullYear(),asOf.getUTCMonth()-n+1,1));
  const empty=msg=>`<div class="gvo-empty">${esc(msg)}</div>`;
  function render(){
    const period=$('period').value, n=period==='all'?Math.max(1,...data.projects.map(p=>{const d=new Date(p.date+'T00:00:00Z');return (asOf.getUTCFullYear()-d.getUTCFullYear())*12+asOf.getUTCMonth()-d.getUTCMonth()+1;})):Number(period);
    const start=startOf(n), ps=$('empty')?.checked?[]:data.projects.filter(p=>{const d=new Date(p.date+'T00:00:00Z');return d>=start&&d<=asOf;});
    $('total').textContent=fmt(ps.length);
    const values=Array.from({length:n},(_,i)=>{const d=new Date(Date.UTC(start.getUTCFullYear(),start.getUTCMonth()+i,1));return [months[d.getUTCMonth()],ps.filter(p=>p.date.startsWith(d.toISOString().slice(0,7))).length];});
    if(!ps.length){$('chart').innerHTML=empty('No project activity in this period');}else{
      const max=Math.max(4,Math.ceil(Math.max(...values.map(v=>v[1]))/4)*4), levels=[0,25,50,75,100];
      $('chart').innerHTML=`<div class="gvo-barplot" role="img" aria-label="${esc(values.map(([m,v])=>`${m}: ${v} projects`).join(', '))}" style="--cols:${n}"><div class="gvo-ylabels" aria-hidden="true">${levels.map(p=>`<span style="--level:${p}%">${max*p/100}</span>`).join('')}</div><div class="gvo-plot" aria-hidden="true">${levels.map(p=>`<i class="gvo-gridline" style="--level:${p}%"></i>`).join('')}${values.map(([m,v],i)=>`<div class="gvo-bar-slot"><span class="gvo-bar ${v===Math.max(...values.map(x=>x[1]))&&v>0?'is-last':''} ${v===0?'is-zero':''}" style="--height:${v/max*100}%" title="${m}: ${v} projects"><span class="gvo-bar-value">${v}</span></span></div>`).join('')}</div><div class="gvo-xlabels" aria-hidden="true">${values.map(([m])=>`<span>${m}</span>`).join('')}</div></div>`;
    }
    const accounts=[...new Map(ps.flatMap(p=>p.accounts||[]).map(a=>[a.id,a])).values()], total=accounts.length;
    $('platform-count').textContent=fmt(new Set(accounts.map(a=>a.platform).filter(Boolean)).size);
    if(!total){$('platforms').innerHTML=empty('No platform data in this period');}else{
      const colors=['#fd7e14','#ffb67e','#ffddbc','#e7e5e4'], order=[...new Set(['Instagram','TikTok','YouTube','X',...accounts.map(a=>a.platform).filter(Boolean)])];let offset=0;
      const dist=order.map((name,i)=>({name,count:accounts.filter(a=>a.platform===name).length,color:colors[i%colors.length]}));
      const segments=dist.filter(d=>d.count).map(d=>{const start=offset;offset+=d.count/total*100;return `${d.color} ${start}% ${offset}%`;}).join(',');
      $('platforms').innerHTML=`<div class="gvo-donut" style="--segments:${segments}" role="img" aria-label="${esc(dist.map(d=>`${d.name}: ${d.count}`).join(', '))}"><div class="gvo-donut-core"><strong>${fmt(total)}</strong><span>Accounts</span></div></div><div class="gvo-legend">${dist.map(d=>`<div class="gvo-legend-row"><i class="gvo-dot" style="background:${d.color}"></i><span>${esc(d.name)}</span><strong title="${d.count} accounts">${(d.count/total*100).toFixed(1).replace(/\.0$/,'')}%</strong></div>`).join('')}</div>`;
    }
    $('list').innerHTML=ps.length?[...ps].sort((a,b)=>b.date.localeCompare(a.date)).slice(0,3).map(p=>`<tr><td>${esc(p.name)}</td><td>${esc(new Intl.DateTimeFormat('en-GB',{day:'2-digit',month:'short',year:'numeric',timeZone:'UTC'}).format(new Date(p.date+'T00:00:00Z')))}</td><td><span class="gvo-status ${esc(p.status.toLowerCase().replace(/ /g,'-'))}">${esc(p.status)}</span></td></tr>`).join(''):'<tr><td colspan="3" class="gvo-empty">No projects available</td></tr>';
  }
  $('period').addEventListener('change',render);$('empty')?.addEventListener('change',render);render();
})();
