import * as THREE from 'three';
import { drawWheelFace, labelFontReady } from './wheel-face';

/**
 * Renders the prize wheel with a flat pixel-art aesthetic. Uses Three.js when
 * WebGL is available and falls back to a rotated 2D canvas. The face itself is
 * drawn by wheel-face.js.
 *
 * Segments show the prize NAME in a large, readable pixel font (no images on
 * the wheel — the prize image is shown in the live pointer display instead).
 *
 * Layout convention (must match App\Services\WheelAnimationService):
 *   segment i occupies clockwise angles [i*seg, (i+1)*seg) starting at the top.
 *   Rotating the wheel clockwise by R degrees brings segment
 *   floor(((360 - R%360)%360)/seg) under the top pointer.
 */

const DEG2RAD = Math.PI / 180;
const FACE_SIZE = 1024;

/** Smooth sampling keeps the pixel font readable while the wheel is rotated. */
function makeFaceTexture(canvas, renderer) {
    const texture = new THREE.CanvasTexture(canvas);
    texture.minFilter = THREE.LinearMipmapLinearFilter;
    texture.magFilter = THREE.LinearFilter;
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = Math.min(4, renderer.capabilities.getMaxAnisotropy());
    return texture;
}

class ThreeWheel {
    constructor(container, segments) {
        this.container = container;
        this.segments = segments;
        this.rotationDeg = 0;
        this._redrawQueued = false;

        const size = Math.min(container.clientWidth || 360, container.clientHeight || 360) || 360;

        this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        this.renderer.setSize(size, size, false);
        this.renderer.domElement.style.width = '100%';
        this.renderer.domElement.style.height = '100%';
        container.appendChild(this.renderer.domElement);

        this.scene = new THREE.Scene();
        this.camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
        this.camera.position.set(0, 0, 5.1); // close in so the disc nearly fills the stage

        this.wheelGroup = new THREE.Group();
        this.scene.add(this.wheelGroup);

        this.texture = makeFaceTexture(drawWheelFace(segments, FACE_SIZE), this.renderer);
        this.face = new THREE.Mesh(
            new THREE.CircleGeometry(2, 96),
            new THREE.MeshBasicMaterial({ map: this.texture, transparent: true })
        );
        this.wheelGroup.add(this.face);

        // Redraw once the label font has loaded so labels use it.
        labelFontReady().then(() => this._scheduleRedraw());

        this._onResize = () => this.resize();
        window.addEventListener('resize', this._onResize);
        this._animate = this._animate.bind(this);
        this._animate();
    }

    _scheduleRedraw() {
        if (this._redrawQueued) return;
        this._redrawQueued = true;
        requestAnimationFrame(() => {
            this._redrawQueued = false;
            this.texture.image = drawWheelFace(this.segments, FACE_SIZE);
            this.texture.needsUpdate = true;
        });
    }

    _animate() {
        this.face.rotation.z = -this.rotationDeg * DEG2RAD;
        this.renderer.render(this.scene, this.camera);
        this._raf = requestAnimationFrame(this._animate);
    }

    setRotationDegrees(deg) {
        this.rotationDeg = deg;
    }

    resize() {
        const size = Math.min(this.container.clientWidth, this.container.clientHeight) || 360;
        this.renderer.setSize(size, size, false);
    }

    dispose() {
        cancelAnimationFrame(this._raf);
        window.removeEventListener('resize', this._onResize);
        this.renderer.dispose();
    }
}

class CanvasWheel {
    constructor(container, segments) {
        this.segments = segments;
        this.rotationDeg = 0;
        this._size = Math.min((container.clientWidth || 360) * 2, 1000);
        const canvas = drawWheelFace(segments, this._size);
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        canvas.style.borderRadius = '50%';
        container.appendChild(canvas);
        this.canvas = canvas;

        labelFontReady().then(() => this._redraw());
    }

    _redraw() {
        const ctx = this.canvas.getContext('2d');
        const fresh = drawWheelFace(this.segments, this._size);
        ctx.clearRect(0, 0, this._size, this._size);
        ctx.drawImage(fresh, 0, 0);
    }

    setRotationDegrees(deg) {
        this.rotationDeg = deg;
        this.canvas.style.transform = `rotate(${deg}deg)`;
    }

    dispose() {}
}

/** Build the best available wheel renderer for the container. */
export function createWheel(container, segments) {
    if (!container) return null;
    container.innerHTML = '';

    try {
        return new ThreeWheel(container, segments);
    } catch (e) {
        console.warn('WebGL wheel unavailable, using 2D fallback.', e);
        return new CanvasWheel(container, segments);
    }
}
