"""Local WebGL smoke test. Run from the repo root with Python Playwright and npm ci."""
import subprocess
from playwright.sync_api import sync_playwright

SERVER = """
import {createServer} from 'vite';
import {svelte} from '@sveltejs/vite-plugin-svelte';
import path from 'node:path';
const server = await createServer({
  configFile:false, optimizeDeps:{include:['svelte','svelte/internal/client','gsap','three']}, logLevel:'silent', plugins:[svelte(),{name:'probe',configureServer(s){s.middlewares.use('/probe',(req,res,next)=>{if(req.url!=='/')return next();res.setHeader('Content-Type','text/html');res.end('<style>body{margin:0}[data-film]{position:relative;width:100vw;height:100vh;overflow:hidden}canvas{display:block;width:100%;height:100%}</style>')})},resolveId(id){if(id==='/probe.js')return id},load(id){if(id==='/probe.js')return "export {mount,unmount} from 'svelte'"}}],
  resolve:{alias:{'@':path.resolve('resources/js')}},
  server:{host:'127.0.0.1',port:5198,hmr:false}
});
await server.listen();
console.log(server.resolvedUrls.local[0]);
"""
RUN = """
async ([style,count,lite,skip])=>{
    const {mount,unmount}=await import('/probe.js');
    const {default:DropStage}=await import('/resources/js/components/draft/DropStage.svelte');
    const {emptyDraft,nextPick,seatPicks}=await import('/resources/js/lib/draft.ts');
    const draft=emptyDraft();
    draft.players=Array.from({length:count},(_,i)=>({id:i+1,name:String(i+1).padStart(40,'X'),pro:false}));
    let after=draft;
    const picks=[];
    for(let i=0;i<count;i++){
        const pick=nextPick(after,'random');
        picks.push(pick);
        after=seatPicks(after,[pick]);
    }
    const shots=[],errors=[];
    const stage=mount(DropStage,{target:document.body,props:{
        draft,lite,idle:'',full:false,sound:{play(){}},onslow(){},onfail(){errors.push('WebGL failed')}
    }});
    await new Promise(resolve=>requestAnimationFrame(resolve));
    if(!lite){
        const {preloadOperator,operator}=await import('/resources/js/lib/drop/world.ts');
        await preloadOperator();
        const rig=operator('#abcdef','near');
        if(!rig.body.getObjectByName('chest')?.isBone)errors.push('Missing GLB skeleton');
    }
    const observer=new MutationObserver(()=>{
        const el=document.querySelector('[data-shot]');
        if(!el || shots.at(-1)===el.dataset.shot)return;
        shots.push(el.dataset.shot);
        if(skip && el.dataset.shot==='flight')stage.finish();
        if(el.dataset.shot==='land' && !picks.every(p=>el.textContent.includes(p.team.name)))errors.push('team mismatch');
    });
    observer.observe(document.body,{subtree:true,childList:true,attributes:true});
    await stage.play(picks,{style,fast:false,last:true});
    observer.disconnect();
    await unmount(stage);
    return {shots,errors};
}
"""
EXPECTED = 'init scan identified flight bay jump impact land complete'.split()
server = subprocess.Popen(['node','--input-type=module','-e',SERVER],stdout=subprocess.PIPE,text=True)
try:
    url = server.stdout.readline().strip()
    with sync_playwright() as pw:
        browser = pw.chromium.launch(args=['--enable-unsafe-swiftshader'])
        page = browser.new_page()
        problems = []
        page.on('pageerror',lambda e: problems.append(str(e)))
        page.on('console',lambda m: problems.append(m.text) if m.type=='error' else None)
        page.goto(url+'probe')
        for case in [('radar',1,False,False),('cards',10,True,False),('cards',10,False,False),('wheel',1,False,False),('radar',1,True,True)]:
            page.set_viewport_size(dict(width=390 if case[2] else 960,height=560))
            result=page.evaluate(RUN,case)
            print(case,result,problems,flush=True)
            assert not result['errors'] and not problems
            assert result['shots']==(EXPECTED[:4] if case[3] else EXPECTED)
        browser.close()
finally:
    server.terminate()
    server.wait()
