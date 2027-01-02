// Original LX equipment and skeleton. Regenerate with node scripts/lx-operator.mjs.
import { writeFileSync } from 'node:fs';
import * as T from 'three';
import { GLTFExporter } from 'three/addons/exporters/GLTFExporter.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import {
    mergeGeometries,
    mergeVertices,
} from 'three/addons/utils/BufferGeometryUtils.js';

globalThis.FileReader = class {
    async readAsArrayBuffer(blob) {
        this.result = await blob.arrayBuffer();
        this.onloadend();
    }
};
const bones = [],
    pieces = [];
function joint(name, parent, x, y, z = 0) {
    const bone = new T.Bone();
    bone.name = name;
    bone.position.set(x, y, z);
    parent?.add(bone);
    bones.push(bone);

    return bone;
}
const root = joint('hips', null, 0, 0.91);
const chest = joint('chest', root, 0, 0.14);
const head = joint('head', chest, 0, 0.48);
const navy = '#263449',
    slate = '#546578',
    ink = '#121c2a',
    gold = '#ffbd50',
    sand = '#a49473';
function part(bone, color, x, y, z, w, h, d, round = false, tilt = 0) {
    const g = round
        ? new T.SphereGeometry(0.5, 12, 8).toNonIndexed()
        : new RoundedBoxGeometry(1, 1, 1, 0.14);
    g.scale(w, h, d).rotateX(tilt).translate(x, y, z);
    g.deleteAttribute('uv');
    const n = g.attributes.position.count;
    const rgb = new T.Color(color);
    const colors = [],
        indices = [],
        weights = [];

    for (let i = 0; i < n; i++) {
        colors.push(rgb.r, rgb.g, rgb.b);
        indices.push(bones.indexOf(bone), 0, 0, 0);
        weights.push(1, 0, 0, 0);
    }

    g.setAttribute('color', new T.Float32BufferAttribute(colors, 3));
    g.setAttribute('skinIndex', new T.Uint16BufferAttribute(indices, 4));
    g.setAttribute('skinWeight', new T.Float32BufferAttribute(weights, 4));
    pieces.push(g);
}
part(root, navy, 0, 0.93, 0, 0.41, 0.27, 0.29, true);
part(root, ink, 0, 1.01, 0, 0.42, 0.08, 0.31);
part(root, sand, 0, 1.01, 0.16, 0.1, 0.06, 0.035);
part(chest, navy, 0, 1.27, 0, 0.52, 0.59, 0.34, true);
part(chest, slate, 0, 1.27, 0.045, 0.414, 0.385, 0.315);
part(chest, ink, 0, 1.28, -0.195, 0.345, 0.455, 0.18);
part(chest, slate, 0, 1.32, -0.286, 0.29, 0.285, 0.065);
part(chest, ink, 0, 1.36, 0.203, 0.24, 0.082, 0.026);

for (let i = 0; i < 3; i++) {
    part(chest, gold, (i - 1) * 0.042, 1.36, 0.22, 0.022, 0.043, 0.008);
    part(chest, navy, (i - 1) * 0.119, 1.19, 0.222, 0.109, 0.165, 0.08);
    part(chest, sand, (i - 1) * 0.119, 1.235, 0.264, 0.07, 0.02, 0.008);
}

part(head, ink, 0, 1.595, 0.015, 0.262, 0.35, 0.253, true);
part(head, slate, 0, 1.717, -0.012, 0.325, 0.254, 0.332, true);
part(head, navy, 0, 1.74, 0.046, 0.315, 0.052, 0.29);
part(head, ink, 0, 1.659, 0.118, 0.29, 0.107, 0.11);
part(head, gold, 0, 1.66, 0.16, 0.242, 0.068, 0.05);
part(head, navy, 0, 1.562, 0.126, 0.17, 0.132, 0.088);

for (let i = -1; i <= 1; i++) {
    part(head, ink, i * 0.036, 1.565, 0.17, 0.015, 0.07, 0.008);
}

for (const s of [-1, 1]) {
    part(head, ink, s * 0.147, 1.637, 0, 0.06, 0.145, 0.111);
    part(chest, sand, s * 0.154, 1.39, 0.17, 0.055, 0.195, 0.087);
    const arm = joint('arm' + (s < 0 ? 'L' : 'R'), chest, s * 0.279, 0.35);
    const elbow = joint('elbow' + (s < 0 ? 'L' : 'R'), arm, 0, -0.307);
    part(arm, navy, s * 0.28, 1.27, 0, 0.17, 0.38, 0.2, true);
    part(arm, slate, s * 0.295, 1.365, 0, 0.176, 0.164, 0.224);
    part(arm, gold, s * 0.298, 1.32, 0, 0.177, 0.027, 0.225);
    part(elbow, navy, s * 0.28, 0.983, 0.019, 0.147, 0.322, 0.153, true, -0.18);
    part(
        elbow,
        slate,
        s * 0.28,
        0.986,
        0.06,
        0.156,
        0.159,
        0.122,
        false,
        -0.18,
    );
    part(elbow, ink, s * 0.28, 0.8, 0.062, 0.132, 0.179, 0.152, true);
    const thigh = joint('thigh' + (s < 0 ? 'L' : 'R'), root, s * 0.122, 0);
    const shin = joint('shin' + (s < 0 ? 'L' : 'R'), thigh, 0, -0.435);
    part(thigh, navy, s * 0.122, 0.721, 0, 0.213, 0.527, 0.25, true);
    part(thigh, ink, s * 0.122, 0.703, 0, 0.219, 0.065, 0.25);
    part(thigh, slate, s * 0.215, 0.703, 0, 0.074, 0.171, 0.17);
    part(shin, navy, s * 0.122, 0.297, 0, 0.166, 0.436, 0.214, true);
    part(shin, slate, s * 0.122, 0.46, 0.082, 0.179, 0.175, 0.134);
    part(shin, ink, s * 0.122, 0.135, 0.011, 0.174, 0.245, 0.208);
    part(shin, ink, s * 0.122, 0.074, 0.059, 0.184, 0.142, 0.307);
    part(shin, slate, s * 0.122, 0.02, 0.059, 0.189, 0.04, 0.31);
}

const mesh = new T.SkinnedMesh(
    mergeVertices(mergeGeometries(pieces)),
    new T.MeshStandardMaterial({
        vertexColors: true,
        roughness: 0.57,
        metalness: 0.21,
    }),
);
mesh.name = 'Vanguard';
mesh.add(root);
mesh.updateMatrixWorld(true);
mesh.bind(new T.Skeleton(bones));
const glb = await new GLTFExporter().parseAsync(mesh, { binary: true });
writeFileSync('resources/js/lib/drop/vanguard.glb', new Uint8Array(glb));
