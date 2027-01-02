/**
 * Builds the LX operator: vanguard.glb and vanguard-far.glb in
 * resources/js/lib/drop.
 *
 *   node scripts/lx-operator.mjs <folder>
 *
 * <folder> holds the files listed in docs/audit/LX-OPERATOR.md. They are the
 * CC0 body of MakeHuman. Everything worn on that body is made here. The film
 * only needs the joint names and the meshes Cloth, Accent and Lens, so another
 * model with the same names can take its place.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import * as T from 'three';
import { GLTFExporter } from 'three/addons/exporters/GLTFExporter.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { SimplifyModifier } from 'three/addons/modifiers/SimplifyModifier.js';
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

const folder = process.argv[2];

if (!folder) {
    throw new Error('Usage: node scripts/lx-operator.mjs <folder>');
}

const read = (name) => readFileSync(path.join(folder, name), 'utf8');
const v3 = (x, y, z) => new T.Vector3(x, y, z);
const { smoothstep, lerp, clamp } = T.MathUtils;

// ---------------------------------------------------------------- The body

const points = [];
const faces = {};
let group = '';

for (const line of read('base.obj').split('\n')) {
    const [kind, ...rest] = line.trim().split(/\s+/);

    if (kind === 'v') {
        points.push(v3(...rest.slice(0, 3).map(Number)));
    } else if (kind === 'g') {
        group = rest[0];
    } else if (kind === 'f') {
        (faces[group] ??= []).push(rest.map((at) => parseInt(at) - 1));
    }
}

for (const [name, share] of [
    ['caucasian-male-young.target', 1],
    ['universal-male-young-maxmuscle-averageweight.target', 0.35],
    ['male-young-maxmuscle-averageweight-idealproportions.target', 0.4],
    ['male-young-averagemuscle-averageweight-idealproportions.target', 0.35],
]) {
    for (const line of read(name).split('\n')) {
        if (line && line[0] !== '#') {
            const [at, ...by] = line.trim().split(/\s+/).map(Number);
            points[at].addScaledVector(v3(...by), share);
        }
    }
}

const SCALE = 0.098;
const ground = Math.min(...faces.body.flat().map((at) => points[at].y));
points.forEach((point) => {
    point.y -= ground;
    point.multiplyScalar(SCALE);
});

const spot = (name) => {
    const all = [...new Set(faces[`joint-${name}`].flat())];
    const sum = v3(0, 0, 0);
    all.forEach((at) => sum.add(points[at]));

    return sum.divideScalar(all.length);
};

// ------------------------------------------- A relaxed stand, arms hanging

/** Every source bone moves with one of these links. */
const links = {};
const link = (name, parent, pivot) =>
    (links[name] = { parent, pivot, turn: new T.Quaternion() });
link('body', null, v3(0, 0, 0));

for (const side of ['l', 'r']) {
    link(`arm-${side}`, 'body', spot(`${side}-shoulder`));
    link(`elbow-${side}`, `arm-${side}`, spot(`${side}-elbow`));
    link(`hand-${side}`, `elbow-${side}`, spot(`${side}-hand`));

    for (let finger = 1; finger <= 5; finger++) {
        for (let part = 1; part <= 3; part++) {
            link(
                `finger-${side}-${finger}-${part}`,
                part > 1
                    ? `finger-${side}-${finger}-${part - 1}`
                    : `hand-${side}`,
                spot(`${side}-finger-${finger}-${part}`),
            );
        }
    }

    link(`thigh-${side}`, 'body', spot(`${side}-upper-leg`));
    link(`shin-${side}`, `thigh-${side}`, spot(`${side}-knee`));
    link(`foot-${side}`, `shin-${side}`, spot(`${side}-ankle`));
}

const matrixOf = (name) => {
    const { parent, pivot, turn } = links[name];
    const own = new T.Matrix4()
        .makeTranslation(pivot)
        .multiply(new T.Matrix4().makeRotationFromQuaternion(turn))
        .multiply(new T.Matrix4().makeTranslation(pivot.clone().negate()));

    return parent ? matrixOf(parent).multiply(own) : own;
};

/** Turns a link so that its bone points the given way. */
function aim(name, from, to, way) {
    const before = matrixOf(name);
    const now = to
        .clone()
        .applyMatrix4(before)
        .sub(from.clone().applyMatrix4(before))
        .normalize();
    const world = new T.Quaternion().setFromUnitVectors(now, way.normalize());
    const parent = new T.Quaternion().setFromRotationMatrix(before);
    links[name].turn.premultiply(
        parent.clone().invert().multiply(world).multiply(parent),
    );
}

for (const side of ['l', 'r']) {
    const s = side === 'l' ? 1 : -1;
    const at = (name) => spot(`${side}-${name}`);
    aim(`arm-${side}`, at('shoulder'), at('elbow'), v3(0, -1, 0));
    aim(`elbow-${side}`, at('elbow'), at('hand'), v3(0, -1, 0));
    aim(`hand-${side}`, at('hand'), at('finger-3-1'), v3(s * 0.02, -1, 0.06));
    aim(`thigh-${side}`, at('upper-leg'), at('knee'), v3(0, -1, 0));
    aim(`shin-${side}`, at('knee'), at('ankle'), v3(0, -1, 0));
    aim(`foot-${side}`, at('ankle'), at('foot-2'), v3(s * 0.08, -0.32, 1));

    // Half a fist: each finger bends on around its own knuckles.
    for (let finger = 1; finger <= 5; finger++) {
        const knots = [1, 2, 3, 4].map((part) =>
            at(`finger-${finger}-${part}`),
        );
        const axis = knots[1]
            .clone()
            .sub(knots[0])
            .cross(knots[3].clone().sub(knots[2]))
            .normalize();
        const bend = finger === 1 ? [0.15, 0.3, 0.3] : [0.75, 0.85, 0.5];
        bend.forEach((by, part) =>
            links[`finger-${side}-${finger}-${part + 1}`].turn.setFromAxisAngle(
                axis,
                by,
            ),
        );
    }
}

/** Which link a source bone follows. */
function linkOf(bone) {
    const side = bone.endsWith('.L') ? 'l' : 'r';
    const finger = bone.match(/^finger(\d)-(\d)/);

    if (finger) {
        return `finger-${side}-${finger[1]}-${finger[2]}`;
    }

    return (
        [
            [/^(wrist|metacarpal)/, 'hand'],
            [/^lowerarm/, 'elbow'],
            [/^upperarm/, 'arm'],
            [/^upperleg/, 'thigh'],
            [/^lowerleg/, 'shin'],
            [/^(foot|toe)/, 'foot'],
        ]
            .filter(([test]) => test.test(bone))
            .map(([, name]) => `${name}-${side}`)[0] ?? 'body'
    );
}

/** The joints of the film. Left is -x there. */
function jointOf(bone) {
    const mark = bone.endsWith('.L') ? 'R' : 'L';
    const found = [
        [/^(wrist|metacarpal|finger|lowerarm)/, 'elbow'],
        [/^upperarm/, 'arm'],
        [/^upperleg/, 'thigh'],
        [/^lowerleg/, 'shin'],
        [/^(foot|toe)/, 'foot'],
    ].find(([test]) => test.test(bone));

    if (found) {
        return [[found[1] + mark, 1]];
    }

    if (/^shoulder/.test(bone)) {
        return [
            ['arm' + mark, 0.45],
            ['chest', 0.55],
        ];
    }

    if (/^(root|pelvis|spine05)/.test(bone)) {
        return [['hips', 1]];
    }

    if (/^spine04/.test(bone)) {
        return [
            ['hips', 0.5],
            ['chest', 0.5],
        ];
    }

    if (/^(spine|clavicle|breast)/.test(bone)) {
        return [['chest', 1]];
    }

    if (/^neck0[12]/.test(bone)) {
        return [
            ['chest', /1$/.test(bone) ? 0.8 : 0.45],
            ['head', /1$/.test(bone) ? 0.2 : 0.55],
        ];
    }

    return [['head', 1]];
}

const source = JSON.parse(read('default_weights.mhw')).weights;
const pulls = points.map(() => ({}));
const holds = points.map(() => ({}));

for (const [bone, list] of Object.entries(source)) {
    const pull = linkOf(bone);
    const joints = jointOf(bone);

    for (const [at, share] of list) {
        pulls[at][pull] = (pulls[at][pull] ?? 0) + share;

        for (const [joint, part] of joints) {
            holds[at][joint] = (holds[at][joint] ?? 0) + share * part;
        }
    }
}

// Helper points carry small shares; make every sum one.
for (const list of [...pulls, ...holds]) {
    const sum = Object.values(list).reduce((all, share) => all + share, 0);

    for (const name of Object.keys(list)) {
        list[name] /= sum;
    }
}

const turned = Object.fromEntries(
    Object.keys(links).map((name) => [name, matrixOf(name)]),
);
const stand = points.map((point, at) => {
    const parts = Object.entries(pulls[at]);
    const sum = parts.reduce((all, [, share]) => all + share, 0);

    if (!sum) {
        return point.clone();
    }

    const moved = v3(0, 0, 0);
    parts.forEach(([name, share]) =>
        moved.addScaledVector(
            point.clone().applyMatrix4(turned[name]),
            share / sum,
        ),
    );

    return moved;
});
const jointAt = (name, side) =>
    links[`${name}-${side}`].pivot
        .clone()
        .applyMatrix4(turned[links[`${name}-${side}`].parent]);
const sole = Math.min(...faces['helper-tights'].flat().map((i) => stand[i].y));
stand.forEach((point) => (point.y -= sole));

const J = Object.fromEntries(
    ['arm', 'elbow', 'hand', 'thigh', 'shin', 'foot'].map((name) => [
        name,
        jointAt(name, 'l').sub(v3(0, sole, 0)),
    ]),
);

// ------------------------------------------------------------- The skeleton

const bones = [];

function joint(name, parent, at) {
    const bone = new T.Bone();
    bone.name = name;
    bone.userData.at = at;
    bone.position.copy(at).sub(parent ? parent.userData.at : v3(0, 0, 0));
    parent?.add(bone);
    bones.push(bone);

    return bone;
}

const hipAt = J.thigh.y;
const neckAt = spot('head').y - sole - 0.105;
const hips = joint('hips', null, v3(0, hipAt, 0));
const chest = joint('chest', hips, v3(0, hipAt + 0.14, -0.01));
joint('head', chest, v3(0, neckAt, 0.005));

for (const [mark, s] of [
    ['L', -1],
    ['R', 1],
]) {
    const at = ({ x, y, z }, depth = z) => v3(s * x, y, depth);
    const arm = joint(`arm${mark}`, chest, at(J.arm));
    joint(`elbow${mark}`, arm, at(J.elbow, J.arm.z));
    // The legs hang straight, so the maths of gait.ts holds.
    const thigh = joint(`thigh${mark}`, hips, at(J.thigh, 0));
    const shin = joint(`shin${mark}`, thigh, v3(s * J.thigh.x, J.shin.y, 0));
    joint(`foot${mark}`, shin, v3(s * J.thigh.x, J.foot.y, 0));
}

const boneAt = (name) => bones.findIndex((bone) => bone.name === name);
console.log(
    'LEG',
    Object.fromEntries(
        Object.entries({
            thigh: hipAt - J.shin.y,
            shin: J.shin.y - J.foot.y,
            hip: hipAt,
            ankle: J.foot.y,
        }).map(([name, value]) => [name, +value.toFixed(3)]),
    ),
    'neck',
    neckAt.toFixed(3),
    'arm',
    J.arm.toArray().map((x) => x.toFixed(3)),
    'elbow',
    J.elbow.y.toFixed(3),
);

// ------------------------------------------------------- Pieces of the model

const made = { Cloth: [], Gear: [], Accent: [], Lens: [] };

/** Adds a piece. `held` gives the joints of a vertex by its index. */
function add(kind, geometry, color, held) {
    const g = geometry.index ? geometry.toNonIndexed() : geometry;
    const from = geometry.index;
    const count = g.attributes.position.count;
    const colors = [];
    const indices = [];
    const weights = [];
    const shade = new T.Color();

    for (let i = 0; i < count; i++) {
        const at = from ? from.getX(i) : i;
        const place = v3().fromBufferAttribute(g.attributes.position, i);
        shade.set(typeof color === 'function' ? color(place) : color);
        colors.push(shade.r, shade.g, shade.b);
        const list = Object.entries(held(at, place))
            .sort((a, b) => b[1] - a[1])
            .slice(0, 4);
        const sum = list.reduce((all, [, share]) => all + share, 0);

        for (let k = 0; k < 4; k++) {
            indices.push(list[k] ? boneAt(list[k][0]) : 0);
            weights.push(list[k] ? list[k][1] / sum : 0);
        }
    }

    for (const name of Object.keys(g.attributes)) {
        if (!['position', 'normal'].includes(name)) {
            g.deleteAttribute(name);
        }
    }

    g.setAttribute('color', new T.Float32BufferAttribute(colors, 3));
    g.setAttribute('skinIndex', new T.Uint16BufferAttribute(indices, 4));
    g.setAttribute('skinWeight', new T.Float32BufferAttribute(weights, 4));
    made[kind].push(g);
}

/** A hard piece on one joint. */
const solid = (kind, name, color, geometry) =>
    add(kind, geometry, color, () => ({ [name]: 1 }));
const box = (w, h, d, x, y, z, round = 0.25, tilt = [0, 0, 0]) => {
    const size = Math.min(w, h, d);
    const g = new RoundedBoxGeometry(
        w,
        h,
        d,
        Math.max(w, h, d) > 0.14 ? 2 : 1,
        size * round,
    );

    return g
        .rotateX(tilt[0])
        .rotateY(tilt[1])
        .rotateZ(tilt[2])
        .translate(x, y, z);
};

/** The body without its small bumps, the way cloth hangs over it. */
const drape = (() => {
    const list = faces['helper-tights'];
    const beside = new Map();

    for (const face of list) {
        face.forEach((at, i) => {
            const mates = beside.get(at) ?? new Set();
            mates.add(face[(i + 1) % 4]).add(face[(i + 3) % 4]);
            beside.set(at, mates);
        });
    }

    const rest = stand.map((point) => point.clone());

    for (let round = 0; round < 7; round++) {
        const before = rest.map((point) => point.clone());

        for (const [at, mates] of beside) {
            const sum = v3(0, 0, 0);
            mates.forEach((mate) => sum.add(before[mate]));
            rest[at].lerp(sum.divideScalar(mates.size), 0.5);
        }
    }

    return rest;
})();

/**
 * A part of the body, moved out along its normals: clothes, a vest or a band.
 * `out` is the distance for a place. Only where `inside` is above zero stays,
 * and triangles on that line are cut, so every hem is smooth.
 */
function shell(kind, color, out, inside, from = drape) {
    const list = faces['helper-tights'];
    const index = new Map();
    const order = [];

    for (const at of list.flat()) {
        if (!index.has(at)) {
            index.set(at, order.length);
            order.push(at);
        }
    }

    const g = new T.BufferGeometry();
    g.setAttribute(
        'position',
        new T.Float32BufferAttribute(
            order.flatMap((at) => from[at].toArray()),
            3,
        ),
    );
    g.setIndex(
        list.flatMap(([a, b, c, d]) =>
            [a, b, c, a, c, d].map((at) => index.get(at)),
        ),
    );
    g.computeVertexNormals();
    const placed = order.map((at, i) => ({
        at: from[at]
            .clone()
            .addScaledVector(
                v3().fromBufferAttribute(g.attributes.normal, i),
                out(from[at]),
            ),
        keep: inside(from[at]),
        held: holds[at],
    }));
    const middle = (a, b) => {
        const way = a.keep / (a.keep - b.keep);
        const held = {};

        for (const [one, share] of [
            [a, 1 - way],
            [b, way],
        ]) {
            for (const [name, value] of Object.entries(one.held)) {
                held[name] = (held[name] ?? 0) + value * share;
            }
        }

        return { at: a.at.clone().lerp(b.at, way), keep: 0, held };
    };
    const spots = [];
    const holders = [];

    for (let i = 0; i < g.index.count; i += 3) {
        const three = [0, 1, 2].map((k) => placed[g.index.getX(i + k)]);
        const cutOut = [];

        three.forEach((corner, k) => {
            const next = three[(k + 1) % 3];

            if (corner.keep > 0) {
                cutOut.push(corner);
            }

            if (corner.keep > 0 !== next.keep > 0) {
                cutOut.push(middle(corner, next));
            }
        });

        for (let k = 1; k + 1 < cutOut.length; k++) {
            for (const corner of [cutOut[0], cutOut[k], cutOut[k + 1]]) {
                spots.push(...corner.at.toArray());
                holders.push(corner.held);
            }
        }
    }

    const whole = new T.BufferGeometry();
    whole.setAttribute('position', new T.Float32BufferAttribute(spots, 3));
    const joined = mergeVertices(whole, 1e-5);
    joined.computeVertexNormals();
    // The merge keeps the order of first use, so the holders can follow.
    const first = [];

    for (let i = 0; i < joined.index.count; i++) {
        first[joined.index.getX(i)] ??= holders[i];
    }

    add(kind, joined, color, (i) => first[i]);
}

/** The lowest of some limits; above zero means inside all of them. */
const within = (...limits) => Math.min(...limits);

const C = {
    cloth: '#4a5a70',
    gear: '#2b3848',
    dark: '#161f2b',
    plate: '#5d6f84',
    boot: '#1d2530',
    glove: '#222c39',
    steel: '#8795a5',
    gold: '#e5b352',
    sand: '#8d8468',
};
const near = (value, middle, width) =>
    Math.max(0, 1 - Math.abs(value - middle) / width);
const side = (place) => Math.sign(place.x) || 1;
const sleeves = new Set(
    holds.flatMap((list, at) => {
        const share = Object.entries(list).reduce(
            (all, [name, value]) =>
                all + (/^(arm|elbow)/.test(name) ? value : 0),
            0,
        );

        return share > 0.5 ? [drape[at], stand[at]] : [];
    }),
);
/** True for the points of the arms; asks for the point itself, not a copy. */
const isArm = (point) => sleeves.has(point);
const waist = hipAt + 0.1;
const top = J.arm.y;

// The uniform: loose on the limbs, with folds at the joints, tucked in boots.
const fold = (place, middle, width, depth) =>
    near(place.y, middle, width) *
    depth *
    (0.5 + 0.5 * Math.sin(place.y * 210 + Math.atan2(place.z, place.x) * 3));
const sleeveEnd = J.hand.y + 0.03;
shell(
    'Cloth',
    C.cloth,
    (place) => {
        if (place.y > neckAt - 0.03) {
            return 0.008;
        }

        if (isArm(place)) {
            return (
                0.013 +
                fold(place, J.elbow.y, 0.14, 0.01) +
                0.006 * near(place.y, sleeveEnd + 0.05, 0.05)
            );
        }

        const leg = 1 - smoothstep(place.y, hipAt - 0.3, hipAt - 0.02);

        return (
            0.011 +
            0.012 * leg +
            fold(place, J.shin.y, 0.16, 0.011) +
            0.012 * near(place.y, 0.3, 0.09) -
            0.012 * (1 - smoothstep(place.y, 0.2, 0.26))
        );
    },
    (place) =>
        within(
            place.y - 0.2,
            neckAt + 0.035 - place.y,
            isArm(place) ? place.y - sleeveEnd : 1,
        ),
);

// Boots: a shaft over the trousers, and a foot with a cap and a sole.
shell(
    'Gear',
    C.boot,
    (place) => 0.019 + 0.011 * near(place.y, 0.25, 0.03),
    (place) => within(place.y - 0.085, 0.262 - place.y),
    stand,
);

/** Values between marks on a line. */
const along = (marks, at) => {
    const i = Math.max(
        1,
        marks.findIndex(([mark]) => mark >= at),
    );
    const [[a, one], [b, two]] = [marks[i - 1], marks[i]];

    return lerp(one, two, (at - a) / (b - a));
};

/** Rings along the foot, closed at the heel and the toes. */
function bootFoot(cx, z0, z1, s, [wide, tall], floor, grow) {
    const [long, round] = [16, 16];
    const spots = [];
    const index = [];

    for (let i = 0; i <= long; i++) {
        // Close rings at both ends make round caps.
        const t = 0.5 - 0.5 * Math.cos((i / long) * Math.PI);
        const z = lerp(z0, z1, t);
        const end = Math.sqrt(Math.max(0, 1 - Math.abs(t * 2 - 1) ** 9));
        const half = (along(wide, t) + grow) * end;
        const high = lerp(0.02, along(tall, t), end);

        for (let k = 0; k < round; k++) {
            const turn = (k / round) * Math.PI * 2;
            const [x, y] = [Math.cos(turn), Math.sin(turn)];
            spots.push(
                cx +
                    Math.sign(x) * Math.abs(x) ** 0.75 * half +
                    s * 0.018 * (t - 0.3),
                floor +
                    (high - floor) *
                        (0.5 + 0.5 * Math.sign(y) * Math.abs(y) ** 0.75),
                z,
            );
        }
    }

    for (let i = 0; i < long; i++) {
        for (let k = 0; k < round; k++) {
            const [a, b] = [i * round + k, i * round + ((k + 1) % round)];
            index.push(a, b, a + round, b, b + round, a + round);
        }
    }

    const g = new T.BufferGeometry();
    g.setAttribute('position', new T.Float32BufferAttribute(spots, 3));
    g.setIndex(index);
    g.computeVertexNormals();

    return g;
}

for (const s of [-1, 1]) {
    const mark = s < 0 ? 'L' : 'R';
    const foot = stand.filter(
        (place, at) =>
            place.y < 0.07 &&
            place.x * s > 0 &&
            (holds[at][`foot${mark}`] ?? 0) > 0.5,
    );
    const z0 = Math.min(...foot.map((place) => place.z)) - 0.014;
    const z1 = Math.max(...foot.map((place) => place.z)) + 0.004;
    const cx = s * J.foot.x;
    const upper = [
        [
            [0, 0.036],
            [0.15, 0.042],
            [0.4, 0.039],
            [0.7, 0.051],
            [0.88, 0.049],
            [1, 0.04],
        ],
        [
            [0, 0.1],
            [0.12, 0.135],
            [0.34, 0.14],
            [0.5, 0.108],
            [0.72, 0.078],
            [0.9, 0.067],
            [1, 0.055],
        ],
    ];
    solid(
        'Gear',
        `foot${mark}`,
        C.boot,
        bootFoot(cx, z0, z1, s, upper, 0.01, 0),
    );
    solid(
        'Gear',
        `foot${mark}`,
        C.dark,
        bootFoot(
            cx,
            z0 - 0.004,
            z1 + 0.005,
            s,
            [
                upper[0],
                [
                    [0, 0.03],
                    [1, 0.032],
                ],
            ],
            0,
            0.005,
        ),
    );

    // Gloves, from the hands of the body with fewer faces.
    const hand = faces.body.filter((face) =>
        face.every(
            (at) =>
                points[at].x * s > 0 &&
                Object.entries(pulls[at]).reduce(
                    (all, [name, share]) =>
                        all + (/^(hand|finger)/.test(name) ? share : 0),
                    0,
                ) > 0.45,
        ),
    );
    const spots = [];

    for (const face of hand) {
        for (const at of [0, 1, 2, 0, 2, 3]) {
            spots.push(...stand[face[at]].toArray());
        }
    }

    let glove = new T.BufferGeometry();
    glove.setAttribute('position', new T.Float32BufferAttribute(spots, 3));
    glove = mergeVertices(glove, 1e-5);
    glove.computeVertexNormals();

    for (let i = 0; i < glove.attributes.position.count; i++) {
        const place = v3().fromBufferAttribute(glove.attributes.position, i);
        place.addScaledVector(
            v3().fromBufferAttribute(glove.attributes.normal, i),
            0.004,
        );
        glove.attributes.position.setXYZ(i, ...place.toArray());
    }

    const total = glove.attributes.position.count;
    glove.deleteAttribute('normal');
    glove = await new SimplifyModifier().modify(
        glove,
        Math.floor(total * 0.72),
    );
    glove.computeVertexNormals();
    solid('Gear', `elbow${mark}`, C.glove, glove);

    // Cuff, watch strap and elbow pad.
    const wrist = sleeveEnd - 0.008;
    solid(
        'Gear',
        `elbow${mark}`,
        C.dark,
        new T.CylinderGeometry(0.046, 0.034, 0.075, 16).translate(
            s * J.hand.x,
            wrist,
            J.hand.z,
        ),
    );
    add(
        'Gear',
        new T.SphereGeometry(0.056, 14, 10)
            .scale(0.9, 1.15, 0.62)
            .translate(s * J.elbow.x, J.elbow.y, J.elbow.z - 0.028),
        C.gear,
        () => ({ [`elbow${mark}`]: 0.5, [`arm${mark}`]: 0.5 }),
    );
    // Knee pad: a cap over a strap.
    const knee = v3(s * J.thigh.x, J.shin.y, J.shin.z);
    add(
        'Gear',
        box(0.118, 0.15, 0.05, knee.x, knee.y + 0.012, knee.z + 0.062, 0.45),
        C.plate,
        () => ({ [`shin${mark}`]: 0.65, [`thigh${mark}`]: 0.35 }),
    );
    add(
        'Gear',
        box(0.084, 0.085, 0.03, knee.x, knee.y + 0.02, knee.z + 0.086, 0.45),
        C.gear,
        () => ({ [`shin${mark}`]: 0.65, [`thigh${mark}`]: 0.35 }),
    );
}

// Plate carrier: the shape of the chest, moved out, with open arms and neck.
shell(
    'Gear',
    C.gear,
    () => 0.03,
    (place) => {
        const wide = Math.abs(place.x);
        const high = smoothstep(place.y, top - 0.17, top + 0.02);
        // Open at the neck, and cut in at the arms.
        const collar = Math.hypot(place.x, (place.y - neckAt - 0.02) * 0.8);

        return within(
            place.y - waist - 0.05,
            J.arm.x - 0.022 - 0.055 * high - wide,
            collar - 0.088,
        );
    },
);

const front = (y) =>
    Math.max(
        ...faces['helper-tights']
            .flat()
            .map((at) => drape[at])
            .filter(
                (place) =>
                    Math.abs(place.x) < 0.1 && Math.abs(place.y - y) < 0.02,
            )
            .map((place) => place.z),
    ) + 0.03;
const rear = (y) =>
    Math.min(
        ...faces['helper-tights']
            .flat()
            .map((at) => drape[at])
            .filter(
                (place) =>
                    Math.abs(place.x) < 0.1 && Math.abs(place.y - y) < 0.02,
            )
            .map((place) => place.z),
    ) - 0.03;
const plateY = top - 0.075;
const f = front(plateY);
const b = rear(plateY);
solid(
    'Gear',
    'chest',
    C.plate,
    box(0.25, 0.25, 0.04, 0, plateY, f + 0.004, 0.45, [-0.05, 0, 0]),
);
solid(
    'Gear',
    'chest',
    C.dark,
    box(0.14, 0.05, 0.012, 0, plateY + 0.075, f + 0.027, 0.4),
);
const pouchY = plateY - 0.185;
const pf = front(pouchY) + 0.012;

for (let i = -1; i <= 1; i++) {
    solid(
        'Gear',
        'chest',
        C.gear,
        box(0.078, 0.135, 0.045, i * 0.084, pouchY, pf + 0.01, 0.3),
    );
    solid(
        'Gear',
        'chest',
        C.dark,
        box(0.08, 0.045, 0.05, i * 0.084, pouchY + 0.055, pf + 0.012, 0.35),
    );
    solid(
        'Gear',
        'chest',
        C.sand,
        box(0.022, 0.05, 0.008, i * 0.084, pouchY + 0.03, pf + 0.038, 0.3),
    );
}

// Radio on the left, a pouch on the right, and shoulder straps.
solid(
    'Gear',
    'chest',
    C.dark,
    box(0.05, 0.12, 0.042, 0.155, pouchY + 0.05, pf - 0.045, 0.3, [0, 0.5, 0]),
);
solid(
    'Gear',
    'chest',
    C.dark,
    new T.CylinderGeometry(0.004, 0.005, 0.2, 6).translate(
        0.163,
        pouchY + 0.2,
        pf - 0.05,
    ),
);
solid(
    'Gear',
    'chest',
    C.gear,
    box(0.06, 0.1, 0.05, -0.155, pouchY, pf - 0.045, 0.3, [0, -0.5, 0]),
);

const shoulder = Math.max(
    ...drape
        .filter(
            (place, at) =>
                faces['helper-tights'].some((face) => face.includes(at)) &&
                Math.abs(Math.abs(place.x) - 0.1) < 0.02,
        )
        .map((place) => place.y),
);
const webbing = new T.Shape([
    new T.Vector2(-0.006, -0.027),
    new T.Vector2(0.006, -0.027),
    new T.Vector2(0.006, 0.027),
    new T.Vector2(-0.006, 0.027),
]);

for (const s of [-1, 1]) {
    solid(
        'Gear',
        'chest',
        C.dark,
        new T.ExtrudeGeometry(webbing, {
            steps: 18,
            bevelEnabled: false,
            extrudePath: new T.CatmullRomCurve3([
                v3(s * 0.098, plateY + 0.1, f + 0.004),
                v3(s * 0.1, top + 0.02, f - 0.006),
                v3(s * 0.102, shoulder + 0.004, (f * 2 + b) / 3),
                v3(s * 0.102, shoulder + 0.017, (f + b) / 2),
                v3(s * 0.102, shoulder + 0.002, (f + b * 2) / 3),
                v3(s * 0.1, top, b - 0.004),
            ]),
        }),
    );
    solid(
        'Gear',
        'chest',
        C.plate,
        box(0.066, 0.05, 0.024, s * 0.099, top + 0.015, f, 0.4, [-0.2, 0, 0]),
    );
}

// Backpack with a drop pack: two small jets.
solid(
    'Gear',
    'chest',
    C.gear,
    box(0.29, 0.37, 0.12, 0, plateY - 0.03, b - 0.055, 0.35),
);
solid(
    'Gear',
    'chest',
    C.plate,
    box(0.235, 0.21, 0.05, 0, plateY + 0.02, b - 0.118, 0.45),
);
solid(
    'Gear',
    'chest',
    C.dark,
    box(0.22, 0.075, 0.07, 0, plateY - 0.15, b - 0.115, 0.4),
);

for (const s of [-1, 1]) {
    solid(
        'Gear',
        'chest',
        C.steel,
        new T.CylinderGeometry(0.034, 0.034, 0.25, 16).translate(
            s * 0.172,
            plateY - 0.05,
            b - 0.06,
        ),
    );
    solid(
        'Gear',
        'chest',
        C.dark,
        new T.CylinderGeometry(0.03, 0.041, 0.06, 16).translate(
            s * 0.172,
            plateY - 0.2,
            b - 0.06,
        ),
    );
}

// Belt with pouches, and a holster on the right leg.
shell(
    'Gear',
    C.dark,
    () => 0.026,
    (place) =>
        isArm(place)
            ? -1
            : within(place.y - waist + 0.045, waist + 0.005 - place.y),
);
const beltZ = front(waist - 0.015);
solid(
    'Gear',
    'hips',
    C.steel,
    box(0.062, 0.042, 0.014, 0, waist - 0.02, beltZ + 0.004, 0.35),
);

for (const [x, z, turn] of [
    [0.15, 0.05, 1],
    [0.172, -0.04, 1.6],
    [-0.15, 0.05, -1],
    [-0.172, -0.04, -1.6],
]) {
    solid(
        'Gear',
        'hips',
        C.gear,
        box(0.075, 0.09, 0.045, x, waist - 0.035, z, 0.35, [0, turn, 0]),
    );
}

const holster = J.thigh.x + 0.098;
solid(
    'Gear',
    'thighR',
    C.dark,
    box(0.04, 0.17, 0.085, holster, hipAt - 0.16, 0.01, 0.35),
);
solid(
    'Gear',
    'thighR',
    C.steel,
    box(
        0.028,
        0.06,
        0.04,
        holster + 0.004,
        hipAt - 0.06,
        -0.006,
        0.35,
        [0.3, 0, 0],
    ),
);

for (const y of [0.13, 0.2]) {
    solid(
        'Gear',
        'thighR',
        C.dark,
        new T.TorusGeometry(0.087, 0.008, 6, 22)
            .rotateX(Math.PI / 2)
            .scale(1, 1.8, 1.05)
            .translate(J.thigh.x, hipAt - y, 0),
    );
}

// ----------------------------------------------- Head: mask, goggles, helmet

const skull = faces.body
    .flat()
    .filter((at) => (holds[at].head ?? 0) > 0.6)
    .map((at) => stand[at]);
const crown = Math.max(...skull.map((place) => place.y));
const face = Math.max(
    ...skull.filter((place) => place.y > crown - 0.11).map((place) => place.z),
);
const nape = Math.min(...skull.map((place) => place.z));
const mid = v3(0, crown - 0.105, (face + nape) / 2);

/** How far the head reaches from its middle in one direction. */
const reach = (way) => {
    let far = 0;
    let sum = 0;

    for (const place of skull) {
        const from = place.clone().sub(mid);
        const length = from.length();
        const pull = clamp((from.dot(way) / length - 0.955) / 0.045, 0, 1) ** 2;
        far += pull * length;
        sum += pull;
    }

    return sum ? far / sum : 0.1;
};
const wrap = (g, out, limit = () => true) => {
    const at = g.attributes.position;

    for (let i = 0; i < at.count; i++) {
        const way = v3().fromBufferAttribute(at, i).normalize();
        limit(way);
        const place = mid.clone().addScaledVector(way, reach(way) + out(way));
        at.setXYZ(i, ...place.toArray());
    }

    const whole = mergeVertices(
        (g.deleteAttribute('uv'), g.deleteAttribute('normal'), g),
        1e-4,
    );
    whole.computeVertexNormals();

    return whole;
};

add(
    'Cloth',
    wrap(new T.SphereGeometry(1, 26, 20), () => 0.005),
    C.gear,
    (i, place) => {
        const up = smoothstep(place.y, neckAt - 0.02, neckAt + 0.06);

        return { head: up, chest: 1 - up };
    },
);

add(
    'Cloth',
    new T.CylinderGeometry(0.066, 0.094, 0.15, 20, 4, true).translate(
        0,
        neckAt - 0.002,
        mid.z - 0.03,
    ),
    C.gear,
    (i, place) => {
        const up = smoothstep(place.y, neckAt - 0.04, neckAt + 0.06);

        return { head: up, chest: 1 - up };
    },
);

// The helmet is high over the ears and lower at the back.
const brim = (way) => {
    const turn = Math.atan2(way.x, way.z);
    const ahead = Math.cos(turn);
    const ears = near(Math.abs(turn), 1.55, 0.62);

    return lerp(1.34, 1.72, smoothstep(-ahead, 0.1, 0.95)) - 0.2 * ears * 0.9;
};
const cap = (out, edge) => {
    const g = new T.SphereGeometry(1, 36, 14, 0, Math.PI * 2, 0, 1);
    const at = g.attributes.position;

    for (let i = 0; i < at.count; i++) {
        const way = v3().fromBufferAttribute(at, i);
        const turn = Math.atan2(way.x, way.z);
        const down = Math.acos(clamp(way.y, -1, 1));
        const low = brim(v3(Math.sin(turn), 0, Math.cos(turn))) + edge;
        const at2 = down * low;
        at.setXYZ(
            i,
            Math.sin(at2) * Math.sin(turn),
            Math.cos(at2),
            Math.sin(at2) * Math.cos(turn),
        );
    }

    return wrap(g, out);
};
solid(
    'Gear',
    'head',
    C.plate,
    cap(() => 0.03, 0),
);
solid(
    'Gear',
    'head',
    C.dark,
    (() => {
        const inner = cap(() => 0.016, 0.06);

        return inner;
    })(),
);

const ear = mid.y - 0.018;
const half = reach(v3(1, 0, 0)) + 0.008;

for (const s of [-1, 1]) {
    // Side rail, headset cup and its band.
    solid(
        'Gear',
        'head',
        C.dark,
        box(0.014, 0.018, 0.13, s * (half + 0.024), mid.y + 0.042, mid.z, 0.4),
    );
    solid(
        'Gear',
        'head',
        C.gear,
        new T.CylinderGeometry(0.04, 0.044, 0.036, 20)
            .rotateZ((-s * Math.PI) / 2)
            .scale(1, 1.18, 0.92)
            .translate(s * (half + 0.012), ear, mid.z - 0.004),
    );
    solid(
        'Gear',
        'head',
        C.steel,
        new T.CylinderGeometry(0.02, 0.024, 0.01, 18)
            .rotateZ((-s * Math.PI) / 2)
            .translate(s * (half + 0.034), ear, mid.z - 0.004),
    );
}

// Microphone, mount at the front and a pack at the back.
solid(
    'Gear',
    'head',
    C.dark,
    new T.TubeGeometry(
        new T.CatmullRomCurve3([
            v3(half + 0.02, ear - 0.025, mid.z + 0.01),
            v3(half + 0.012, ear - 0.055, mid.z + 0.05),
            v3(0.045, ear - 0.066, face + 0.006),
        ]),
        10,
        0.0045,
        6,
    ),
);
solid(
    'Gear',
    'head',
    C.dark,
    box(0.05, 0.05, 0.022, 0, mid.y + 0.072, face + 0.008, 0.35, [-0.35, 0, 0]),
);
solid(
    'Gear',
    'head',
    C.gear,
    box(0.085, 0.05, 0.03, 0, mid.y + 0.03, nape - 0.03, 0.4),
);

// Goggles: a bent lens in a frame that follows the face.
const bent = (kind, wide, tall, deep, out, color) => {
    const g = new RoundedBoxGeometry(wide, tall, deep, 3, deep * 0.49);
    const at = g.attributes.position;
    const radius = 0.1;

    for (let i = 0; i < at.count; i++) {
        const turn = at.getX(i) / radius;
        const depth = radius + at.getZ(i) + out;
        at.setXYZ(
            i,
            Math.sin(turn) * depth * 0.93,
            at.getY(i) - 0.006 * Math.cos(turn * 1.2),
            Math.cos(turn) * depth - radius,
        );
    }

    g.computeVertexNormals();
    g.translate(0, mid.y - 0.003, face + 0.006);
    solid(kind, 'head', color, g);
};
bent('Gear', 0.2, 0.08, 0.034, 0, C.dark);
bent('Lens', 0.172, 0.054, 0.034, 0.006, C.gold);

// --------------------------------------------------------------- LX marks

/** The letters L and X from bars, flat on z = 0. */
function mark(size) {
    const bar = (w, h, x, y, turn = 0) =>
        new T.BoxGeometry(w, h, 0.006)
            .rotateZ(turn)
            .translate(x, y, 0)
            .scale(size, size, 1);

    return mergeGeometries([
        bar(0.2, 1, -0.62, 0),
        bar(0.6, 0.2, -0.42, -0.4),
        bar(0.2, 1.16, 0.42, 0, 0.56),
        bar(0.2, 1.16, 0.42, 0, -0.56),
    ]);
}

solid(
    'Accent',
    'chest',
    '#ffffff',
    mark(0.034).translate(0, plateY + 0.075, f + 0.035),
);
solid(
    'Accent',
    'chest',
    '#ffffff',
    mark(0.1)
        .rotateY(Math.PI)
        .translate(0, plateY + 0.02, b - 0.145),
);
solid(
    'Accent',
    'head',
    '#ffffff',
    box(0.045, 0.016, 0.006, 0, mid.y + 0.036, nape - 0.046, 0.3),
);

for (const s of [-1, 1]) {
    const mark2 = s < 0 ? 'L' : 'R';
    // A band around each sleeve, and a line on the side of the helmet.
    shell(
        'Accent',
        '#ffffff',
        () => 0.019,
        (place) =>
            side(place) === s && isArm(place)
                ? 0.016 - Math.abs(place.y - (J.elbow.y + 0.125))
                : -1,
    );
    solid(
        'Accent',
        'head',
        '#ffffff',
        box(0.005, 0.008, 0.1, s * (half + 0.032), mid.y + 0.042, mid.z, 0.3),
    );
    add(
        'Accent',
        box(
            0.04,
            0.01,
            0.006,
            s * J.thigh.x,
            J.shin.y + 0.02,
            J.shin.z + 0.103,
            0.3,
        ),
        '#ffffff',
        () => ({ [`shin${mark2}`]: 0.65, [`thigh${mark2}`]: 0.35 }),
    );
}

// ------------------------------------------------------------------ Export

/** Writes one file. `share` is how much of the detail stays. */
async function write(target, share) {
    const rig = new T.Group();
    rig.name = 'Operator';
    rig.add(hips);
    rig.updateMatrixWorld(true);
    const skeleton = new T.Skeleton(bones);
    let triangles = 0;

    for (const [name, pieces] of Object.entries(made)) {
        let whole = mergeVertices(mergeGeometries(pieces), 1e-4);

        if (name !== 'Accent') {
            whole = await new SimplifyModifier().modify(
                whole,
                Math.floor(whole.attributes.position.count * (1 - share)),
            );
        }

        const { normal, color, skinIndex, skinWeight } = whole.attributes;
        // Bytes instead of floats: the same look in a third of the size.
        const small = (from, Kind, scale) =>
            new T.BufferAttribute(
                new Kind(from.array.map((value) => Math.round(value * scale))),
                from.itemSize,
                scale > 1,
            );
        whole.setAttribute('normal', small(normal, Int8Array, 127));
        whole.setAttribute('color', small(color, Uint8Array, 255));
        whole.setAttribute('skinIndex', small(skinIndex, Uint8Array, 1));
        whole.setAttribute('skinWeight', small(skinWeight, Uint8Array, 255));
        triangles += whole.index.count / 3;
        const mesh = new T.SkinnedMesh(
            whole,
            new T.MeshStandardMaterial({
                name,
                vertexColors: true,
                roughness: { Cloth: 0.92, Lens: 0.2 }[name] ?? 0.55,
                metalness: { Gear: 0.15 }[name] ?? 0,
            }),
        );
        mesh.name = name;
        rig.add(mesh);
        mesh.bind(skeleton, new T.Matrix4());
    }

    const warn = console.warn;
    // The exporter rounds byte normals again, and says so for each mesh.
    console.warn = () => {};
    const glb = await new GLTFExporter().parseAsync(rig, { binary: true });
    console.warn = warn;
    writeFileSync(target, new Uint8Array(glb));
    console.log(
        target,
        `${Math.round(glb.byteLength / 1024)} KB`,
        `${triangles} triangles`,
    );
}

const out = process.argv[3] ?? 'resources/js/lib/drop';
await write(path.join(out, 'vanguard.glb'), 0.72);
await write(path.join(out, 'vanguard-far.glb'), 0.24);
