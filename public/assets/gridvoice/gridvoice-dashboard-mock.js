/* Fictional demo records only. Keep this source separate from the renderer.
   Replace with actual project records only after the data contract is agreed. */
(() => {
  const platforms = ['Instagram','TikTok','YouTube','X'];
  const accounts=platforms.flatMap((platform,i)=>Array.from({length:[50,30,15,5][i]},(_,j)=>({id:`demo-${platform}-${j+1}`,platform})));
  const groups=[
    [7,[8,21]], [8,[4,16,25]], [9,[3,12,19]], [10,[2,9,16,22,29]], [11,[3,7,10,14,20,26]], [12,[1,2,3,4,5]]
  ];
  const names=['Creator Discovery','Lifestyle Network Study','Audience Research','Food Creator Research','Travel Creator Shortlist','Community Mapping','Digital Audience Mapping','Retail Talent Research','Content Partner Study','Creator Network Review','Lifestyle Discovery','Brand Creator Mapping','Beauty Research','Seasonal Creator Study','Product Creator Search','Community Discovery','Talent Shortlist','Creator Research','Beauty Creator Mapping','Digital Creator Study','Lifestyle Campaign Research','Social Creator Study','Creator Portfolio Review','Lifestyle Discovery'];
  const projects=groups.flatMap(([month,days])=>days.map(day=>({date:`2026-${String(month).padStart(2,'0')}-${String(day).padStart(2,'0')}`}))).map((p,i)=>({id:`PRJ-${String(i+1).padStart(3,'0')}`,name:names[i],date:p.date,status:i>=22?'On track':i%4===0?'At risk':'Completed',accounts:Array.from({length:15},(_,j)=>accounts[(i*7+j)%accounts.length])}));
  // Three latest illustrative entries. No claim about actual company projects.
  projects[21].name='Talent Shortlist'; projects[22].name='Beauty Creator Mapping'; projects[23].name='Lifestyle Discovery';
  window.GridVoiceDashboardMock={asOf:'2026-12-08',platforms,projects};
})();
