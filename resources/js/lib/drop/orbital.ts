import {
    Mesh,
    PerspectiveCamera,
    PlaneGeometry,
    Scene,
    ShaderMaterial,
    SphereGeometry,
    WebGLRenderer,
} from 'three';

// Continuous noise in object space avoids seams at the globe's meridian.
const field = `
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
`;

const globe = `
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
`;

const survey = `
    varying vec3 point;
    uniform float sector;
    void main() {
        vec3 p = position;
        float altitude = relief(vec3(p.xy*.68, sector));
        p.z = max(0., altitude-.29) * 2.4;
        point = p;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(p,1.);
    }
`;

const contours = `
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
`;

export function orbital(canvas: HTMLCanvasElement, light: boolean) {
    const context = canvas.getContext('webgl2', { alpha: true });

    if (!context) {
        return;
    }

    const renderer = new WebGLRenderer({ canvas, context, alpha: true });
    // Avoid building up a GPU backlog on slow devices or software WebGL.
    let fence: WebGLSync | null = null;
    const scene = new Scene();
    const camera = new PerspectiveCamera(43, 1, 0.025, 40);
    const time = { value: 0 };
    const sector = { value: 1 };
    const defines = { OCTAVES: light ? 3 : 5 };
    const earth = new Mesh(
        new SphereGeometry(1, light ? 80 : 160, light ? 48 : 96),
        new ShaderMaterial({
            defines,
            uniforms: { time },
            vertexShader:
                field +
                `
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
            `,
            fragmentShader: field + globe,
        }),
    );
    const segments = light ? 56 : 128;
    const terrain = new Mesh(
        new PlaneGeometry(10, 10, segments, segments),
        new ShaderMaterial({
            defines,
            uniforms: { time, sector },
            vertexShader: field + survey,
            fragmentShader: contours,
            transparent: true,
        }),
    );
    scene.add(earth, terrain);

    return {
        resize(width: number, height: number) {
            if (!width || !height) {
                return;
            }

            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            renderer.setPixelRatio(
                Math.min(
                    window.devicePixelRatio,
                    (light ? 540 : 1280) / Math.max(width, height),
                ),
            );
            renderer.setSize(width, height, false);
        },
        frame(seconds: number, seed: number) {
            if (fence) {
                const status = context.clientWaitSync(fence, 0, 0);

                if (status === context.TIMEOUT_EXPIRED) {
                    return;
                }

                context.deleteSync(fence);
                fence = null;
            }

            time.value = seconds;
            sector.value = seed;
            earth.visible = seconds < 4;
            terrain.visible = !earth.visible;

            if (earth.visible) {
                const dive = Math.max(0, (seconds - 2.3) / 1.7) ** 2;
                const start =
                    3.65 / Math.min(camera.aspect, 1) - seconds * 0.14;
                camera.position.set(0, 0, start + (1.06 - start) * dive);
                camera.lookAt(0, 0, 0);
                earth.rotation.set(0.28, seconds * 0.32, -0.27);
            } else {
                const angle = seconds * 0.13 + seed;
                const range = 5.3 + 4 * Math.exp(-(seconds - 4) * 2);
                camera.position.set(
                    Math.sin(angle) * range,
                    -Math.cos(angle) * range,
                    4.2,
                );
                camera.up.set(0, 0, 1);
                camera.lookAt(0, 0, 0.56);
            }

            renderer.render(scene, camera);
            fence = context.fenceSync(context.SYNC_GPU_COMMANDS_COMPLETE, 0);
        },
        dispose() {
            if (fence) {
                context.deleteSync(fence);
            }

            for (const mesh of [earth, terrain]) {
                mesh.geometry.dispose();
                mesh.material.dispose();
            }

            renderer.dispose();
            renderer.forceContextLoss();
        },
    };
}
