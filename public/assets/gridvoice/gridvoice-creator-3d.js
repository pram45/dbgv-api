/* Original procedural WebGL artwork. No external models, libraries or network requests. */
(() => {
 const stage=document.querySelector('#gv-stage'), canvas=document.querySelector('#gv-creator-canvas');
 if(!stage||!canvas)return;
 const toggle=document.querySelector('#gv-motion-toggle'), reset=document.querySelector('#gv-motion-reset');
 const label=stage.parentElement.querySelector('.gv-motion-dock span');
 const fallback=()=>{
   // Offline rendered 64-frame rotation for browsers without WebGL.
   const c=canvas.cloneNode(false);canvas.replaceWith(c);const ctx=c.getContext('2d');
   if(!ctx){stage.classList.remove('is-live');toggle.disabled=true;reset.disabled=true;label.textContent='3D preview';return;}
   const atlas=new Image();let frame=0,paused=matchMedia('(prefers-reduced-motion: reduce)').matches,drag=false,x=0,raf=0,last=0;
   function ui(){toggle.setAttribute('aria-pressed',String(paused));toggle.setAttribute('aria-label',paused?'Play rotation':'Pause rotation');toggle.innerHTML=paused?'<svg viewBox="0 0 24 24"><path d="m9 5 11 7-11 7z"/></svg>':'<svg viewBox="0 0 24 24"><path d="M9 5v14M15 5v14"/></svg>';}
   function paint(){if(!atlas.complete||!atlas.naturalWidth)return;const r=c.getBoundingClientRect(),dpr=Math.min(devicePixelRatio||1,1.5);const w=Math.round(r.width*dpr),h=Math.round(r.height*dpr);if(!w||!h)return;if(c.width!==w||c.height!==h){c.width=w;c.height=h;}ctx.clearRect(0,0,w,h);const i=((Math.round(frame)%64)+64)%64,scale=Math.min(w/600,h/400),dw=600*scale,dh=400*scale;ctx.drawImage(atlas,i%8*600,Math.floor(i/8)*400,600,400,(w-dw)/2,(h-dh)/2,dw,dh);}
   function tick(t){if(paused||drag||document.hidden){raf=0;last=0;return;}let dt=last?Math.min(.1,(t-last)/1000):0;last=t;frame+=dt*8;paint();raf=requestAnimationFrame(tick);}
   function stop(){cancelAnimationFrame(raf);raf=0;last=0;}function start(){if(!raf&&!paused&&!drag&&!document.hidden)raf=requestAnimationFrame(tick);}
   atlas.onload=()=>{paint();stage.classList.add('is-live');stage.dataset.renderer='frames';ui();start();};atlas.onerror=()=>{toggle.disabled=true;reset.disabled=true;label.textContent='3D preview';};
   toggle.addEventListener('click',()=>{paused=!paused;ui();paused?stop():start();});reset.addEventListener('click',()=>{frame=0;paint();});
   stage.addEventListener('pointerdown',e=>{if(e.button!==0)return;drag=true;x=e.clientX;stage.setPointerCapture(e.pointerId);stop();});stage.addEventListener('pointermove',e=>{if(!drag)return;frame+=(e.clientX-x)*.18;x=e.clientX;paint();});for(const ev of ['pointerup','pointercancel','lostpointercapture'])stage.addEventListener(ev,()=>{drag=false;start();});
   window.addEventListener('resize',paint);document.addEventListener('visibilitychange',()=>document.hidden?stop():start());matchMedia('(prefers-reduced-motion: reduce)').addEventListener?.('change',e=>{if(e.matches){paused=true;stop();ui();}});atlas.src=stage.dataset.rotation;
 };
 const gl=canvas.getContext('webgl',{alpha:true,antialias:true,premultipliedAlpha:true}); if(!gl){fallback();return;}
 const vs=`attribute vec3 p,n; attribute vec3 color; attribute float gloss; uniform vec2 scale; uniform vec3 shift; uniform vec2 angle; varying vec3 N,P,C; varying float G;
 vec3 rot(vec3 v){float a=angle.x,b=angle.y;v=vec3(cos(a)*v.x+sin(a)*v.z,v.y,-sin(a)*v.x+cos(a)*v.z);return vec3(v.x,cos(b)*v.y-sin(b)*v.z,sin(b)*v.y+cos(b)*v.z);}
 void main(){P=rot(p)+shift; N=rot(n); C=color;G=gloss;gl_Position=vec4(P.xy*scale,-P.z*.12,1.);}`;
 const fs=`precision mediump float; varying vec3 N,P,C;varying float G;void main(){vec3 n=normalize(N);vec3 l=normalize(vec3(-.65,.9,.85));vec3 fill=normalize(vec3(.9,.3,-.8));vec3 v=vec3(0.,0.,1.);float d=max(dot(n,l),0.);float f=max(dot(n,fill),0.);float spec=pow(max(dot(n,normalize(l+v)),0.),mix(18.,85.,G))*mix(.14,.75,G);float rim=pow(1.-max(dot(n,v),0.),3.);vec3 c=C*(.40+.58*d+.17*f)+vec3(1.,.96,.89)*spec+vec3(1.,.86,.70)*rim*.095;gl_FragColor=vec4(clamp(c,0.,1.),1.);}`;
 function shader(type,src){const s=gl.createShader(type);gl.shaderSource(s,src);gl.compileShader(s);if(!gl.getShaderParameter(s,gl.COMPILE_STATUS))throw Error(gl.getShaderInfoLog(s));return s;}
 let prog;try{prog=gl.createProgram();gl.attachShader(prog,shader(gl.VERTEX_SHADER,vs));gl.attachShader(prog,shader(gl.FRAGMENT_SHADER,fs));gl.linkProgram(prog);if(!gl.getProgramParameter(prog,gl.LINK_STATUS))throw Error(gl.getProgramInfoLog(prog));}catch(e){console.warn(e);fallback();return;}
 gl.useProgram(prog);gl.enable(gl.DEPTH_TEST);gl.clearColor(0,0,0,0);
 const loc={};for(const k of ['p','n','color','gloss'])loc[k]=gl.getAttribLocation(prog,k);for(const k of ['scale','shift','angle'])loc[k]=gl.getUniformLocation(prog,k);
 const rgb=h=>h.match(/../g).map(x=>parseInt(x,16)/255), norm=v=>{let d=Math.hypot(...v)||1;return v.map(x=>x/d);};
 const mesh=[];let data=[];const vertex=(p,n,c,g)=>data.push(...p,...n,...c,g);
 function grid(fn,nu,nv,c,g){for(let i=0;i<nu;i++)for(let j=0;j<nv;j++){let a=fn(i/nu,j/nv),b=fn((i+1)/nu,j/nv),d=fn(i/nu,(j+1)/nv),e=fn((i+1)/nu,(j+1)/nv);for(const v of [a,b,e,a,e,d])vertex(v[0],v[1],c,g);}}
 function box(center,half,r,hex,g=.35){const c=rgb(hex);for(let axis=0;axis<3;axis++)for(let sign of [-1,1]){let j=(axis+1)%3,k=(axis+2)%3;grid((u,v)=>{let q=[0,0,0];q[axis]=sign*half[axis];q[j]=(u*2-1)*half[j];q[k]=(v*2-1)*half[k];let inner=q.map((x,i)=>Math.max(-half[i]+r,Math.min(half[i]-r,x)));let n=norm(q.map((x,i)=>x-inner[i]));return [inner.map((x,i)=>x+n[i]*r+center[i]),n];},24,24,c,g);}}
 function lathe(center,profile,hex,g=.5,axis='z'){let c=rgb(hex);for(let k=0;k<profile.length-1;k++){let [r1,z1]=profile[k],[r2,z2]=profile[k+1];const nr= z2-z1,nz=-(r2-r1);grid((u,v)=>{let a=u*Math.PI*2,r=r1+(r2-r1)*v,z=z1+(z2-z1)*v,n=norm([nr*Math.cos(a),nr*Math.sin(a),nz]);let p=[r*Math.cos(a),r*Math.sin(a),z];if(axis==='y'){p=[p[0],p[2],p[1]];n=[n[0],n[2],n[1]];}return [p.map((x,i)=>x+center[i]),n];},64,1,c,g);}}
 function cyl(center,r,h,hex,g=.5,axis='z'){let b=Math.min(.045,h*.25,r*.2);lathe(center,[[0,-h/2],[r-b,-h/2],[r,-h/2+b],[r,h/2-b],[r-b,h/2],[0,h/2]],hex,g,axis);}
 function torus(center,R,r,hex,g=.65){grid((u,v)=>{let a=u*2*Math.PI,b=v*2*Math.PI,n=[Math.cos(a)*Math.cos(b),Math.sin(a)*Math.cos(b),Math.sin(b)];return [[center[0]+(R+r*Math.cos(b))*Math.cos(a),center[1]+(R+r*Math.cos(b))*Math.sin(a),center[2]+r*Math.sin(b)],n];},64,24,rgb(hex),g);}
 function sphere(center,r,hex,g=.65){grid((u,v)=>{let a=u*2*Math.PI,b=v*Math.PI,n=[Math.sin(b)*Math.cos(a),Math.cos(b),Math.sin(b)*Math.sin(a)];return [n.map((x,i)=>center[i]+x*r),n];},36,20,rgb(hex),g);}
 function finish(){const b=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,b);gl.bufferData(gl.ARRAY_BUFFER,new Float32Array(data),gl.STATIC_DRAW);mesh.push({b,count:data.length/10});data=[];}
 // camera: tactile clay body, metallic lens, viewfinder, shutter and back screen.
 box([0,0,0],[1.15,.76,.45],.23,'ed702b',.48);box([-.03,.69,-.02],[.43,.25,.35],.12,'ffb070',.4);box([-.78,.79,-.02],[.21,.10,.24],.07,'fff2df',.45);box([.83,0,.19],[.32,.64,.32],.20,'d34a11',.42);
 cyl([-.12,-.02,.44],.67,.18,'f9d4a9',.55);cyl([-.12,-.02,.67],.59,.35,'ac3c13',.62);torus([-.12,-.02,.87],.48,.11,'ffb070',.70);cyl([-.12,-.02,.89],.43,.08,'352923',.85);cyl([-.12,-.02,.944],.34,.045,'57463c',.9);sphere([-.12,-.02,.77],.28,'624b42',.92);torus([-.12,-.02,.96],.29,.018,'bb8a64',.65);cyl([.72,.43,.455],.105,.04,'fff3de',.5);
 box([-.14,-.02,-.46],[.75,.51,.05],.07,'59463b',.6);box([-.14,-.02,-.52],[.67,.43,.025],.025,'a58977',.7);cyl([.83,.20,-.49],.12,.06,'ffcf9e',.5);finish();
 // microphone: soft ivory capsule, warm metal grille rings, stem.
 box([0,.20,0],[.25,.55,.25],.24,'fff0db',.45);for(let i=0;i<5;i++){cyl([0,.25+i*.09,0],.244,.024,'b58262',.55,'y');}cyl([0,-.43,0],.11,.30,'cc541d',.5,'y');cyl([0,-.60,0],.30,.09,'d96627',.6,'y');finish();
 // play tile: rounded ceramic badge, sculpted triangular play mark.
 box([0,0,0],[.48,.40,.15],.15,'fff2df',.45);const tri=[[-.10,-.18,.158],[-.10,.18,.158],[.23,0,.158]];for(const p of tri)vertex(p,[0,0,1],rgb('e8590c'),.45);for(const p of tri.map(p=>[p[0],p[1],-.158]))vertex(p,[0,0,-1],rgb('e8590c'),.45);finish();
 // little ceramic floating bead
 sphere([0,0,0],.16,'fff3df',.6);finish();
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');let paused=reduced.matches, dragging=false,angle=.53,tilt=.20,lastX=0,lastY=0,last=0,clock=0,raf=0,visible=true;
 function ui(){toggle.setAttribute('aria-pressed',String(paused));toggle.setAttribute('aria-label',paused?'Play rotation':'Pause rotation');toggle.innerHTML=paused?'<svg viewBox="0 0 24 24"><path d="m9 5 11 7-11 7z"/></svg>':'<svg viewBox="0 0 24 24"><path d="M9 5v14M15 5v14"/></svg>';}
 function draw(i,x,y,z,a,b){const m=mesh[i];gl.bindBuffer(gl.ARRAY_BUFFER,m.b);for(const [k,size,offset] of [['p',3,0],['n',3,12],['color',3,24],['gloss',1,36]]){gl.enableVertexAttribArray(loc[k]);gl.vertexAttribPointer(loc[k],size,gl.FLOAT,false,40,offset);}gl.uniform3f(loc.shift,x,y,z);gl.uniform2f(loc.angle,a,b);gl.drawArrays(gl.TRIANGLES,0,m.count);}
 function render(){const rect=canvas.getBoundingClientRect();if(!rect.width||!rect.height)return;let dpr=Math.min(devicePixelRatio||1,1.65),w=Math.round(rect.width*dpr),h=Math.round(rect.height*dpr);if(canvas.width!==w||canvas.height!==h){canvas.width=w;canvas.height=h;}gl.viewport(0,0,w,h);gl.clear(gl.COLOR_BUFFER_BIT|gl.DEPTH_BUFFER_BIT);const aspect=w/h,sy=Math.min(.56,.43*aspect),sx=sy/aspect;gl.uniform2f(loc.scale,sx,sy);let bob=Math.sin(clock*1.6)*.07;draw(0,.08,-.04+bob,0,angle,tilt);draw(1,1.58,.48+Math.sin(clock*1.5+1)*.12,-.1,-.30+Math.sin(clock*.7)*.5,-.24);draw(2,-1.39,-.75+Math.sin(clock*1.7+2)*.10,.5,-.45+Math.sin(clock*.8)*.4,-.13);draw(3,-1.55,.66+Math.sin(clock)*.14,-.1,0,0);draw(3,1.50,-.80+Math.sin(clock+3)*.1,.2,0,0);}
 function loop(t){if(!visible||paused||dragging){raf=0;last=0;return;}let dt=last?Math.min(.05,(t-last)/1000):0;last=t;angle+=dt*.42;clock+=dt;render();raf=requestAnimationFrame(loop);}
 function start(){if(!raf&&visible&&!paused&&!dragging){last=0;raf=requestAnimationFrame(loop);}}
 toggle.addEventListener('click',()=>{paused=!paused;ui();if(paused){cancelAnimationFrame(raf);raf=0;}else start();});reset.addEventListener('click',()=>{angle=.53;tilt=.20;clock=0;render();});
 stage.addEventListener('pointerdown',e=>{if(e.button!==0)return;dragging=true;lastX=e.clientX;lastY=e.clientY;stage.setPointerCapture(e.pointerId);cancelAnimationFrame(raf);raf=0;});stage.addEventListener('pointermove',e=>{if(!dragging)return;angle+=(e.clientX-lastX)*.012;tilt=Math.max(-.6,Math.min(.6,tilt+(e.clientY-lastY)*.007));lastX=e.clientX;lastY=e.clientY;render();});for(const ev of ['pointerup','pointercancel','lostpointercapture'])stage.addEventListener(ev,()=>{dragging=false;start();});
 window.addEventListener('resize',render);document.addEventListener('visibilitychange',()=>{visible=!document.hidden;if(!visible){cancelAnimationFrame(raf);raf=0;}else start();});reduced.addEventListener?.('change',()=>{if(reduced.matches){paused=true;cancelAnimationFrame(raf);raf=0;ui();}});canvas.addEventListener('webglcontextlost',e=>{e.preventDefault();cancelAnimationFrame(raf);raf=0;paused=true;stage.classList.remove('is-live');toggle.disabled=true;reset.disabled=true;label.textContent='3D preview';});
 render();stage.classList.add('is-live');stage.dataset.renderer='webgl';ui();start();
})();
