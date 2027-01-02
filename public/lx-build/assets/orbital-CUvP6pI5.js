import{C as e,D as t,O as n,S as r,k as i,t as a,v as o}from"./three.module-DZ1Vli69.js";var s=`
    float hash(vec3 p) {
        p = fract(p * .1031);
        p += dot(p, p.yxz + 33.33);
        return fract((p.x + p.y) * p.z);
    }
    float lattice(vec3 p) {
        vec3 i = floor(p), f = fract(p);
        f = f*f*(3.-2.*f);
        vec3 x = vec3(1,0,0), y = x.zxy, z = x.yzx;
        return mix(
            mix(mix(hash(i), hash(i+x), f.x), mix(hash(i+y), hash(i+x+y), f.x), f.y),
            mix(mix(hash(i+z), hash(i+x+z), f.x), mix(hash(i+y+z), hash(i+x+y+z), f.x), f.y),
            f.z
        );
    }
    float relief(vec3 p) {
        float h = 0., amp = .52;
        for (int i=0; i<OCTAVES; i++) {
            h += amp * lattice(p);
            amp *= .5;
            p = p.yzx * 2.13 + 1.7;
        }
        return h;
    }
`,c=`
    varying vec2 surface;
    varying vec3 local;
    varying vec3 normalView;
    uniform float time;
    void main() {
        vec3 p = normalize(local);
        vec3 n = normalize(normalView);
        float h = surface.x;
        float coast = smoothstep(.478,.49,h);
        float sun = max(dot(n,normalize(vec3(-.8,.65,.22))),0.);
        vec3 water = vec3(.014,.08,.17);
        vec3 land = vec3(.09,.49,.47) * (.6 + h);
        vec3 col = mix(water, land, coast) * (.38 + sun);
        float city = step(.89,hash(floor(p*235.))) * coast * (1.-smoothstep(.49,.56,h));
        col += vec3(1.,.71,.29)*city;
        float clouds = surface.y;
        col += vec3(.68,.85,.96) * smoothstep(.49,.71,clouds)*(.25+sun);
        float rim = pow(1.-max(n.z,0.),3.);
        col += vec3(.25,.76,1.) * rim;
        vec2 grid = vec2(atan(p.z,p.x),asin(clamp(p.y,-1.,1.))) * 8.;
        vec2 lines = 1.-smoothstep(vec2(.01),vec2(.05),abs(sin(grid)));
        col += vec3(.1,.45,.55)*max(lines.x,lines.y)*.48;
        float scan = abs(n.y - .88*cos(min(time,2.25)*2.0944));
        col += vec3(.2,.95,.91)*exp(-scan*45.)*(1.-smoothstep(2.25,2.7,time));
        gl_FragColor = vec4(col,1.);
    }
`,l=`
    varying vec3 point;
    uniform float sector;
    void main() {
        vec3 p = position;
        float altitude = relief(vec3(p.xy*.68, sector));
        p.z = max(0., altitude-.29) * 2.4;
        point = p;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p,1.);
    }
`,u=`
    varying vec3 point;
    uniform float time;
    void main() {
        vec3 n = normalize(cross(dFdx(point), dFdy(point)));
        float sun = max(dot(n,normalize(vec3(-1.,.6,.55))),0.);
        float h = point.z*13.;
        float contour = 1.-smoothstep(.0, max(.022,fwidth(h)),abs(fract(h+.5)-.5));
        vec2 lines = abs(fract(point.xy*2.+.5)-.5);
        float grid = 1.-smoothstep(.0,.032,min(lines.x,lines.y));
        float r = length(point.xy);
        float wave = exp(-abs(r-mod(time*1.85,4.5))*11.);
        vec3 color = vec3(.025,.26,.32) * (sun+.32) + vec3(.13,.88,.9)*(contour*.42+grid*.21);
        color += vec3(1.,.72,.28)*(wave+.8*exp(-r*2.));
        gl_FragColor = vec4(color,1.-smoothstep(2.6,5.,r));
    }
`;function d(d,f){let p=d.getContext(`webgl2`,{alpha:!0});if(!p)return;let m=new a({canvas:d,context:p,alpha:!0}),h=null,g=new t,_=new r(43,1,.025,40),v={value:0},y={value:1},b={OCTAVES:f?3:5},x=new o(new i(1,f?80:160,f?48:96),new n({defines:b,uniforms:{time:v},vertexShader:s+`
                varying vec2 surface;
                uniform float time;
                varying vec3 local;
                varying vec3 normalView;
                void main() {
                    local = position;
                    surface = vec2(relief(position*3.6+5.), relief(position*6.+vec3(time*.06,0.,0.)));
                    normalView = normalMatrix * normal;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.);
                }
            `,fragmentShader:s+c})),S=f?56:128,C=new o(new e(10,10,S,S),new n({defines:b,uniforms:{time:v,sector:y},vertexShader:s+l,fragmentShader:u,transparent:!0}));return g.add(x,C),{resize(e,t){e&&t&&(_.aspect=e/t,_.updateProjectionMatrix(),m.setPixelRatio(Math.min(window.devicePixelRatio,(f?540:1280)/Math.max(e,t))),m.setSize(e,t,!1))},frame(e,t){if(h){if(p.clientWaitSync(h,0,0)===p.TIMEOUT_EXPIRED)return;p.deleteSync(h),h=null}if(v.value=e,y.value=t,x.visible=e<4,C.visible=!x.visible,x.visible){let t=Math.max(0,(e-2.3)/1.7)**2,n=3.65/Math.min(_.aspect,1)-e*.14;_.position.set(0,0,n+(1.06-n)*t),_.lookAt(0,0,0),x.rotation.set(.28,e*.32,-.27)}else{let n=e*.13+t,r=5.3+4*Math.exp(-(e-4)*2);_.position.set(Math.sin(n)*r,-Math.cos(n)*r,4.2),_.up.set(0,0,1),_.lookAt(0,0,.56)}m.render(g,_),h=p.fenceSync(p.SYNC_GPU_COMMANDS_COMPLETE,0)},dispose(){h&&p.deleteSync(h);for(let e of[x,C])e.geometry.dispose(),e.material.dispose();m.dispose(),m.forceContextLoss()}}}export{d as orbital};