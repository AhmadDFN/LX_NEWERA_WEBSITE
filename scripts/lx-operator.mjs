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
const navy = '#3a4b63',
    slate = '#7f93a8',
    ink = '#1a2636',
    gold = '#ffbd50',
    sand = '#b3a27f';

function skin(g, color, weigh) {
    const n = g.attributes.position.count;
    const rgb = new T.Color(color);
    const colors = [],
        indices = [],
        weights = [];

    for (let i = 0; i < n; i++) {
        const [near, far, share] = weigh(g.attributes.position.getY(i));
        colors.push(rgb.r, rgb.g, rgb.b);
        indices.push(bones.indexOf(near), bones.indexOf(far), 0, 0);
        weights.push(1 - share, share, 0, 0);
    }

    g.setAttribute('color', new T.Float32BufferAttribute(colors, 3));
    g.setAttribute('skinIndex', new T.Uint16BufferAttribute(indices, 4));
    g.setAttribute('skinWeight', new T.Float32BufferAttribute(weights, 4));
    pieces.push(g);
}

/** A hard piece that moves with one bone. */
function part(bone, color, x, y, z, w, h, d, round = false, tilt = 0) {
    const g = round
        ? new T.SphereGeometry(0.5, 12, 8).toNonIndexed()
        : new RoundedBoxGeometry(1, 1, 1, 0.14);
    g.scale(w, h, d).rotateX(tilt).translate(x, y, z);
    g.deleteAttribute('uv');
    skin(g, color, () => [bone, bone, 0]);
}

/**
 * The suit under the armour: rings of [height, half width, half depth, shift].
 * Rings near a joint follow both bones, so a bent knee or elbow stays whole.
 */
function suit(color, x, rings, chain) {
    const sides = 12;
    const at = ([y, w, d, z = 0], side) => {
        const turn = (side / sides) * Math.PI * 2;

        return [x + Math.cos(turn) * w, y, z + Math.sin(turn) * d];
    };
    const points = [];

    for (let i = 0; i + 1 < rings.length; i++) {
        for (let side = 0; side < sides; side++) {
            const [a, b] = [at(rings[i], side), at(rings[i], side + 1)];
            const [c, d] = [at(rings[i + 1], side), at(rings[i + 1], side + 1)];
            points.push(...a, ...b, ...c, ...b, ...d, ...c);
        }
    }

    let g = new T.BufferGeometry();
    g.setAttribute('position', new T.Float32BufferAttribute(points, 3));
    g = mergeVertices(g);
    g.computeVertexNormals();
    skin(g.toNonIndexed(), color, (y) => {
        for (const [joint, near, far, blend] of chain) {
            if (y > joint - blend) {
                const share = T.MathUtils.smoothstep(joint - y, -blend, blend);

                return [near, far, share];
            }
        }

        const last = chain.at(-1)[2];

        return [last, last, 0];
    });
}

suit(
    navy,
    0,
    [
        [1.6, 0.06, 0.065],
        [1.5, 0.07, 0.075],
        [1.455, 0.13, 0.095],
        [1.41, 0.205, 0.115],
        [1.3, 0.215, 0.14],
        [1.18, 0.185, 0.13],
        [1.06, 0.162, 0.115],
        [0.96, 0.178, 0.125],
        [0.87, 0.172, 0.125],
        [0.81, 0.09, 0.09],
    ],
    [
        [1.53, head, chest, 0.05],
        [1.05, chest, root, 0.1],
    ],
);
part(root, ink, 0, 1.0, 0, 0.385, 0.075, 0.285);
part(root, sand, 0, 1.0, 0.145, 0.09, 0.055, 0.03);

for (const s of [-1, 1]) {
    part(root, slate, s * 0.19, 0.93, 0.03, 0.06, 0.15, 0.15);
}

part(chest, slate, 0, 1.3, 0.05, 0.375, 0.34, 0.25);
part(chest, ink, 0, 1.3, -0.185, 0.335, 0.43, 0.17);
part(chest, slate, 0, 1.34, -0.275, 0.28, 0.27, 0.06);
part(chest, ink, 0, 1.385, 0.178, 0.22, 0.075, 0.026);

for (let i = 0; i < 3; i++) {
    part(chest, gold, (i - 1) * 0.042, 1.385, 0.194, 0.022, 0.04, 0.008);
    part(chest, navy, (i - 1) * 0.11, 1.2, 0.187, 0.1, 0.15, 0.07);
    part(chest, sand, (i - 1) * 0.11, 1.24, 0.224, 0.064, 0.018, 0.008);
}

part(head, ink, 0, 1.6, 0.015, 0.225, 0.3, 0.235, true);
part(head, slate, 0, 1.69, -0.008, 0.28, 0.235, 0.305, true);
part(head, navy, 0, 1.715, 0.045, 0.272, 0.045, 0.26);
part(head, ink, 0, 1.638, 0.105, 0.25, 0.095, 0.1);
part(head, gold, 0, 1.639, 0.142, 0.208, 0.058, 0.045);
part(head, navy, 0, 1.55, 0.11, 0.145, 0.115, 0.08);

for (let i = -1; i <= 1; i++) {
    part(head, ink, i * 0.032, 1.55, 0.151, 0.013, 0.06, 0.008);
}

for (const s of [-1, 1]) {
    const mark = s < 0 ? 'L' : 'R';
    part(head, ink, s * 0.13, 1.62, 0, 0.05, 0.125, 0.1);
    part(chest, sand, s * 0.13, 1.4, 0.125, 0.045, 0.16, 0.1);

    const arm = joint('arm' + mark, chest, s * 0.265, 0.35);
    const elbow = joint('elbow' + mark, arm, 0, -0.3);
    suit(
        navy,
        s * 0.265,
        [
            [1.46, 0.05, 0.055],
            [1.425, 0.08, 0.085],
            [1.34, 0.083, 0.09],
            [1.22, 0.066, 0.072],
            [1.13, 0.056, 0.06],
            [1.1, 0.057, 0.061],
            [1.07, 0.056, 0.06],
            [1.0, 0.06, 0.062],
            [0.9, 0.046, 0.046],
            [0.84, 0.04, 0.04],
        ],
        [[1.1, arm, elbow, 0.055]],
    );
    part(arm, slate, s * 0.282, 1.385, 0, 0.165, 0.15, 0.2);
    part(elbow, ink, s * 0.265, 1.105, -0.045, 0.1, 0.1, 0.06);
    part(elbow, slate, s * 0.272, 0.975, 0.012, 0.118, 0.15, 0.12);
    part(elbow, ink, s * 0.265, 0.872, 0, 0.096, 0.04, 0.1);
    // A loose fist with a thumb.
    part(elbow, ink, s * 0.262, 0.8, 0.004, 0.062, 0.095, 0.092);
    part(elbow, ink, s * 0.25, 0.752, 0.012, 0.07, 0.055, 0.078);
    part(elbow, ink, s * 0.232, 0.805, 0.046, 0.034, 0.07, 0.036);

    const thigh = joint('thigh' + mark, root, s * 0.105, 0);
    const shin = joint('shin' + mark, thigh, 0, -0.435);
    const foot = joint('foot' + mark, shin, 0, -0.375);
    suit(
        navy,
        s * 0.105,
        [
            [0.96, 0.07, 0.08],
            [0.9, 0.098, 0.112],
            [0.78, 0.099, 0.114],
            [0.64, 0.082, 0.094],
            [0.53, 0.068, 0.078],
            [0.475, 0.066, 0.075],
            [0.42, 0.065, 0.074, -0.004],
            [0.33, 0.069, 0.079, -0.014],
            [0.22, 0.055, 0.06, -0.006],
            [0.12, 0.05, 0.055],
        ],
        [[0.475, thigh, shin, 0.06]],
    );
    part(thigh, ink, s * 0.105, 0.7, 0, 0.196, 0.05, 0.215);
    part(thigh, slate, s * 0.19, 0.71, 0, 0.06, 0.16, 0.14);
    part(shin, slate, s * 0.105, 0.478, 0.07, 0.125, 0.13, 0.075);
    part(shin, slate, s * 0.105, 0.31, 0.058, 0.112, 0.2, 0.07);
    part(shin, ink, s * 0.105, 0.185, 0, 0.128, 0.16, 0.145);
    part(foot, ink, s * 0.105, 0.085, 0.005, 0.122, 0.115, 0.155);
    part(foot, ink, s * 0.105, 0.065, 0.095, 0.124, 0.09, 0.2);
    part(foot, slate, s * 0.105, 0.016, 0.055, 0.13, 0.032, 0.3);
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
