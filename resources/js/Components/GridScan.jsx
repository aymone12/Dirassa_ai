import { useEffect, useRef } from 'react';
import * as THREE from 'three';

export default function GridScan({
    sensitivity = 0.55,
    lineThickness = 1,
    linesColor = '#2F293A',
    gridScale = 0.1,
    scanColor = '#5979ef',
    scanOpacity = 0.4,
    enablePost = true,
    bloomIntensity = 0.6,
    chromaticAberration = 0.002,
    noiseIntensity = 0.01,
    lineJitter = 0.1,
    scanGlow = 0.5,
    scanSoftness = 2,
    enableWebcam = false,
    showPreview = false,
}) {
    const containerRef = useRef(null);
    const frameRef = useRef(null);

    useEffect(() => {
        if (!containerRef.current) return undefined;

        const container = containerRef.current;
        const scene = new THREE.Scene();
        const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
        const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        const clock = new THREE.Clock();

        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.setSize(container.clientWidth, container.clientHeight);
        container.appendChild(renderer.domElement);

        const material = new THREE.ShaderMaterial({
            transparent: true,
            uniforms: {
                uTime: { value: 0 },
                uResolution: { value: new THREE.Vector2(container.clientWidth, container.clientHeight) },
                uSensitivity: { value: sensitivity },
                uLineThickness: { value: lineThickness },
                uGridScale: { value: gridScale },
                uScanOpacity: { value: scanOpacity },
                uBloom: { value: enablePost ? bloomIntensity : 0 },
                uChromatic: { value: chromaticAberration },
                uNoise: { value: noiseIntensity },
                uJitter: { value: lineJitter },
                uScanGlow: { value: scanGlow },
                uScanSoftness: { value: scanSoftness },
                uLinesColor: { value: new THREE.Color(linesColor) },
                uScanColor: { value: new THREE.Color(scanColor) },
            },
            vertexShader: `
                varying vec2 vUv;
                void main() {
                    vUv = uv;
                    gl_Position = vec4(position.xy, 0.0, 1.0);
                }
            `,
            fragmentShader: `
                precision highp float;
                varying vec2 vUv;
                uniform vec2 uResolution;
                uniform float uTime;
                uniform float uSensitivity;
                uniform float uLineThickness;
                uniform float uGridScale;
                uniform float uScanOpacity;
                uniform float uBloom;
                uniform float uChromatic;
                uniform float uNoise;
                uniform float uJitter;
                uniform float uScanGlow;
                uniform float uScanSoftness;
                uniform vec3 uLinesColor;
                uniform vec3 uScanColor;

                float random(vec2 st) {
                    return fract(sin(dot(st.xy, vec2(12.9898, 78.233))) * 43758.5453123);
                }

                float gridLine(vec2 uv) {
                    vec2 jitter = vec2(
                        sin((uv.y + uTime * 0.08) * 24.0),
                        cos((uv.x - uTime * 0.06) * 24.0)
                    ) * uJitter * 0.004;
                    vec2 grid = abs(fract((uv + jitter) / max(uGridScale, 0.02)) - 0.5);
                    float line = min(grid.x, grid.y);
                    float thickness = (uLineThickness / max(uResolution.x, uResolution.y)) * 95.0;
                    return 1.0 - smoothstep(thickness, thickness + 0.006, line);
                }

                void main() {
                    vec2 uv = vUv;
                    float scanY = fract(uTime * 0.16);
                    float scan = 1.0 - smoothstep(0.0, 0.18 * uScanSoftness, abs(uv.y - scanY));
                    float radial = 1.0 - smoothstep(0.2, 0.9, distance(uv, vec2(0.5)));
                    float line = gridLine(uv) * (0.35 + radial * uSensitivity);
                    float noise = (random(uv * uResolution + uTime) - 0.5) * uNoise;

                    vec3 base = uLinesColor * line;
                    vec3 glow = uScanColor * scan * (uScanOpacity + uBloom * 0.35);
                    vec3 chroma = vec3(uChromatic * scan, 0.0, -uChromatic * scan) * 25.0;
                    vec3 color = base + glow + chroma + noise;
                    float alpha = clamp(line * 0.7 + scan * uScanGlow + radial * 0.08, 0.0, 0.9);

                    gl_FragColor = vec4(color, alpha);
                }
            `,
        });

        const mesh = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), material);
        scene.add(mesh);

        const handleResize = () => {
            const width = container.clientWidth;
            const height = container.clientHeight;
            renderer.setSize(width, height);
            material.uniforms.uResolution.value.set(width, height);
        };

        const animate = () => {
            material.uniforms.uTime.value = clock.getElapsedTime();
            renderer.render(scene, camera);
            frameRef.current = requestAnimationFrame(animate);
        };

        window.addEventListener('resize', handleResize);
        animate();

        return () => {
            window.removeEventListener('resize', handleResize);
            cancelAnimationFrame(frameRef.current);
            material.dispose();
            mesh.geometry.dispose();
            renderer.forceContextLoss();
            renderer.dispose();
            renderer.domElement.remove();
        };
    }, [
        sensitivity,
        lineThickness,
        linesColor,
        gridScale,
        scanColor,
        scanOpacity,
        enablePost,
        bloomIntensity,
        chromaticAberration,
        noiseIntensity,
        lineJitter,
        scanGlow,
        scanSoftness,
        enableWebcam,
        showPreview,
    ]);

    return <div ref={containerRef} className="absolute inset-0 overflow-hidden" />;
}
