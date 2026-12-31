/* Taza en 3D que se gira arrastrando. Lleva el diseño (un canvas plano) pegado alrededor.
   Se carga solo en la página de la taza. Si el equipo no soporta 3D, designer.js usa mug-flat.js.
   Las medidas van en centímetros: 8,2 de diámetro y 9,6 de alto. */
import {
  BackSide, BoxGeometry, CanvasTexture, CatmullRomCurve3, Color, CylinderGeometry, DirectionalLight, Float32BufferAttribute,
  Group, LatheGeometry, Mesh, MeshBasicMaterial, MeshStandardMaterial, NeutralToneMapping, PerspectiveCamera, PlaneGeometry,
  PMREMGenerator, Scene, SRGBColorSpace, TubeGeometry, Vector2, Vector3, WebGLRenderer,
} from './vendor/three/three.module.min.js';
import { clamp, prefersReduced } from './core/dom.js';

const RADIUS = 4.1;
const INNER_RADIUS = 3.72;
const HEIGHT = 9.6;
const WHITE = '#fbfbfc';
const BLACK = '#1b1a1f';
const HEAT_SECONDS = 2.2;
const MAX_TILT = 0.22;

/** Puntos de una esquina redondeada, de un ángulo a otro. */
const corner = (x, y, r, from, to, steps = 8) => Array.from({ length: steps + 1 }, (_, i) => {
  const a = from + (to - from) * i / steps;
  return new Vector2(x + r * Math.cos(a), y + r * Math.sin(a));
});

function outsideGeometry() {
  const foot = 0.26;
  const lip = (RADIUS - INNER_RADIUS) / 2;
  return new LatheGeometry([
    new Vector2(3.1, 0.14), new Vector2(3.3, 0.02),
    ...corner(RADIUS - foot, foot, foot, -Math.PI / 2, 0),
    // Puntos pegados a las esquinas: sin ellos el brillo del borde se estira por toda la pared.
    new Vector2(RADIUS, foot + 0.04), new Vector2(RADIUS, HEIGHT - lip - 0.04),
    ...corner(RADIUS - lip, HEIGHT - lip, lip, 0, Math.PI),
  ], 128);
}

function insideGeometry() {
  const lip = (RADIUS - INNER_RADIUS) / 2;
  const geometry = new LatheGeometry([
    new Vector2(INNER_RADIUS, HEIGHT - lip), new Vector2(INNER_RADIUS, HEIGHT - lip - 0.04),
    ...[9, 8.4, 7.8, 7, 6, 5, 3, 1.3].map((y) => new Vector2(INNER_RADIUS, y)),
    ...corner(INNER_RADIUS - 0.8, 1.2, 0.8, 0, -Math.PI / 2),
    new Vector2(0.001, 0.4),
  ], 128);
  // Más oscura cuanto más adentro, como en una taza de verdad.
  const { position } = geometry.attributes;
  const shades = [];
  for (let i = 0; i < position.count; i += 1) {
    const light = 0.36 + 0.64 * (position.getY(i) / HEIGHT) ** 5;
    shades.push(light, light, light);
  }
  geometry.setAttribute('color', new Float32BufferAttribute(shades, 3));
  return geometry;
}

function handleGeometry() {
  const inWall = -(RADIUS - 0.2);
  const curve = new CatmullRomCurve3([
    [inWall, 7.75], [-4.75, 7.95], [-6.05, 7.65], [-6.85, 6.45], [-6.85, 4.75], [-6.2, 3.2], [-5.05, 2.2], [inWall, 1.85],
  ].map(([z, y]) => new Vector3(0, y, z)), false, 'centripetal');
  const geometry = new TubeGeometry(curve, 96, 0.47, 24);
  geometry.scale(1.35, 1, 1);
  geometry.computeVertexNormals();
  return geometry;
}

/** El estudio que se refleja en la cerámica: paredes claras y dos luces grandes. */
function studio(renderer) {
  const room = new Scene();
  const box = (size, position, brightness, side) => {
    const mesh = new Mesh(new BoxGeometry(...size), new MeshBasicMaterial({ color: new Color().setScalar(brightness), side }));
    mesh.position.set(...position);
    room.add(mesh);
  };
  box([40, 24, 40], [0, 4, 0], 0.57, BackSide);
  box([1, 12, 12], [-17, 8, 8], 5.5);
  box([1, 14, 4], [17, 6, 4], 2.4);
  box([18, 1, 18], [0, 15, 2], 2.2);
  const generator = new PMREMGenerator(renderer);
  const { texture } = generator.fromScene(room, 0.07, 0.1, 100, { size: 512 });
  generator.dispose();
  return texture;
}

/** Sombra suave en la mesa. */
function shadowMesh() {
  const canvas = Object.assign(document.createElement('canvas'), { width: 256, height: 256 });
  const ctx = canvas.getContext('2d');
  const gradient = ctx.createRadialGradient(128, 128, 30, 128, 128, 128);
  gradient.addColorStop(0, 'rgba(25, 23, 28, .5)');
  gradient.addColorStop(0.45, 'rgba(25, 23, 28, .2)');
  gradient.addColorStop(1, 'rgba(25, 23, 28, 0)');
  ctx.fillStyle = gradient;
  ctx.fillRect(0, 0, 256, 256);
  const mesh = new Mesh(
    new PlaneGeometry(14, 14),
    new MeshBasicMaterial({ map: new CanvasTexture(canvas), transparent: true, depthWrite: false, toneMapped: false }),
  );
  mesh.rotation.x = -Math.PI / 2;
  mesh.position.y = -0.02;
  return mesh;
}

export class Mug3D {
  #size;
  #canvas;
  #renderer;
  #scene = new Scene();
  #camera = new PerspectiveCamera(25.5, 1, 15, 70);
  #mug = new Group();
  #texture;
  #handle;
  #heat = { value: 1 };
  #heatTarget = 1;
  #angle = 0;
  #angleTarget = 0;
  #tilt = 0;
  #tiltTarget = 0;
  #frame = 0;
  #lastTime = 0;
  #isMagic = false;

  /** flat es el canvas con el diseño y size, su medida en milímetros. Falla si no hay WebGL. */
  constructor(canvas, flat, size) {
    this.#canvas = canvas;
    this.#size = size;
    this.#renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true });
    this.#renderer.toneMapping = NeutralToneMapping;
    this.#scene.environment = studio(this.#renderer);
    const sun = new DirectionalLight('#ffffff', 0.9);
    sun.position.set(-6, 12, 14);
    this.#scene.add(sun, this.#mug, shadowMesh());
    this.#buildMug(flat);
    this.#listen();
    new ResizeObserver(() => this.#resize()).observe(canvas);
  }

  /** Vuelve a leer el diseño y el tipo de taza. */
  update(isMagic) {
    this.#texture.needsUpdate = true;
    if (isMagic !== this.#isMagic) {
      this.#isMagic = isMagic;
      this.#handle.color.set(isMagic ? BLACK : WHITE);
      this.#heat.value = isMagic ? 0 : 1;   // la mágica aparece fría y se calienta sola
      this.#heatTarget = 1;
    }
    this.#start();
  }

  get isHot() { return this.#heatTarget === 1; }

  setHot(isHot) {
    this.#heatTarget = Number(isHot);
    this.#start();
  }

  /** Gira hasta dejar de frente un punto del diseño, en milímetros desde la izquierda. */
  lookAt(mm) {
    const angle = -(mm - this.#size.width / 2) / (RADIUS * 10);
    const turns = Math.round((this.#angleTarget - angle) / (Math.PI * 2));
    this.#angleTarget = angle + turns * Math.PI * 2;   // por el camino más corto
    this.#start();
  }

  #buildMug(flat) {
    this.#texture = new CanvasTexture(flat);
    this.#texture.colorSpace = SRGBColorSpace;
    this.#texture.anisotropy = this.#renderer.capabilities.getMaxAnisotropy();
    const glaze = (options) => new MeshStandardMaterial({ color: WHITE, roughness: 0.3, ...options });
    this.#handle = glaze();

    const angle = this.#size.width / 10 / RADIUS;
    const wrap = new CylinderGeometry(RADIUS + 0.012, RADIUS + 0.012, this.#size.height / 10, 128, 1, true, -angle / 2, angle);
    wrap.translate(0, HEIGHT / 2, 0);

    this.#mug.add(
      new Mesh(outsideGeometry(), this.#heatable(glaze())),
      new Mesh(insideGeometry(), glaze({ vertexColors: true })),
      new Mesh(handleGeometry(), this.#handle),
      new Mesh(wrap, this.#heatable(glaze({ color: '#ffffff', map: this.#texture }))),
    );
  }

  /** Material de la mágica: negro en frío, y con el calor se aclara de abajo hacia arriba. */
  #heatable(material) {
    material.onBeforeCompile = (shader) => {
      shader.uniforms.heat = this.#heat;
      shader.uniforms.cold = { value: new Color(BLACK) };
      shader.vertexShader = shader.vertexShader
        .replace('#include <common>', '#include <common>\nvarying vec3 vMug;')
        .replace('#include <begin_vertex>', '#include <begin_vertex>\nvMug = position;');
      shader.fragmentShader = shader.fragmentShader
        .replace('#include <common>', '#include <common>\nvarying vec3 vMug;\nuniform float heat;\nuniform vec3 cold;')
        .replace('#include <map_fragment>', `#include <map_fragment>
          float wave = 0.35 * sin(vMug.x * 1.3 + vMug.z) + 0.25 * sin(vMug.z * 2.1 - vMug.x);
          float level = heat * ${(HEIGHT + 5).toFixed(1)} - 2.5;
          diffuseColor.rgb = mix(cold, diffuseColor.rgb, smoothstep(-1.8, 1.8, level - vMug.y + wave));`);
    };
    return material;
  }

  /** Arrastrar gira la taza. Con el teclado, las flechas. */
  #listen() {
    let last = null;
    let speed = 0;
    this.#canvas.addEventListener('pointerdown', (e) => {
      last = e;
      speed = 0;
      this.#canvas.setPointerCapture(e.pointerId);
    });
    this.#canvas.addEventListener('pointermove', (e) => {
      if (!last) return;
      const perPixel = 4.2 / this.#canvas.clientWidth;
      const turn = (e.clientX - last.clientX) * perPixel;
      speed = speed * 0.6 + turn * 0.4;
      this.#angle += turn;
      this.#angleTarget = this.#angle;
      this.#tiltTarget = clamp(this.#tiltTarget + (e.clientY - last.clientY) * perPixel * 0.5, -0.12, MAX_TILT);
      last = e;
      this.#start();
    });
    const release = () => {
      if (!last) return;
      last = null;
      if (!prefersReduced()) this.#angleTarget += clamp(speed * 9, -1.6, 1.6);   // sigue un poco por el impulso
      this.#tiltTarget = 0;
      this.#start();
    };
    for (const type of ['pointerup', 'pointercancel']) this.#canvas.addEventListener(type, release);
    this.#canvas.addEventListener('keydown', (e) => {
      const step = { ArrowLeft: -0.5, ArrowRight: 0.5 }[e.key];
      if (!step) return;
      e.preventDefault();
      this.#angleTarget += step;
      this.#start();
    });
    this.#canvas.addEventListener('webglcontextrestored', () => this.#start());
  }

  #resize() {
    const { clientWidth: width, clientHeight: height } = this.#canvas;
    if (!width || !height) return;   // está oculta
    this.#renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    this.#renderer.setSize(width, height, false);
    this.#camera.aspect = width / height;
    this.#camera.position.set(0, 14, 31.8);
    this.#camera.lookAt(0, 4.45, 0);
    this.#camera.updateProjectionMatrix();
    this.#render();   // cambiar el tamaño borra el canvas: se dibuja en el momento para que no parpadee
  }

  /** Dibuja mientras algo se mueve, y se detiene. */
  #start() {
    if (this.#frame) return;
    this.#lastTime = 0;
    this.#frame = requestAnimationFrame((time) => this.#step(time));
  }

  #step(time) {
    const seconds = this.#lastTime ? Math.min(0.05, (time - this.#lastTime) / 1000) : 1 / 60;
    this.#lastTime = time;
    const isInstant = prefersReduced();
    const ease = isInstant ? 1 : 1 - Math.exp(-seconds * 5.5);
    this.#angle += (this.#angleTarget - this.#angle) * ease;
    this.#tilt += (this.#tiltTarget - this.#tilt) * ease;
    const heatLeft = this.#heatTarget - this.#heat.value;
    const heatStep = isInstant ? 1 : seconds / HEAT_SECONDS;
    this.#heat.value += clamp(heatLeft, -heatStep, heatStep);
    this.#render();

    const isMoving = Math.abs(this.#angleTarget - this.#angle) > 0.0005
      || Math.abs(this.#tiltTarget - this.#tilt) > 0.0005 || this.#heat.value !== this.#heatTarget;
    this.#frame = isMoving ? requestAnimationFrame((next) => this.#step(next)) : 0;
  }

  #render() {
    this.#mug.rotation.set(this.#tilt, this.#angle, 0, 'XYZ');
    this.#mug.position.x = Math.sin(this.#angle) * 1.15;   // se corre para que entre el asa
    this.#mug.position.y = Math.sin(Math.abs(this.#tilt)) * (RADIUS - 0.3);   // inclinada, se apoya en el borde
    this.#renderer.render(this.#scene, this.#camera);
  }
}
