/**
 * BOSFEST / STM CUP — Interactive 36-Team Knockout Bracket Engine
 * Supports drag-to-pan, smooth zoom, auto-fit, camera presets, team search,
 * live Road-to-Final path tracing, fullscreen, theme toggle, and match inspector.
 */

function createBracketController(config) {
    const canvasW = config.canvas?.width || 2680;
    const canvasH = config.canvas?.height || 1090;
    const edges = Array.isArray(config.edges) ? config.edges : [];
    const matches = config.matches || {};

    // Build bidirectional adjacency maps for instant upstream + downstream path tracing
    const upstreamMap = {};
    const downstreamMap = {};

    edges.forEach((edge) => {
        if (!upstreamMap[edge.to]) upstreamMap[edge.to] = [];
        upstreamMap[edge.to].push(edge.from);

        if (!downstreamMap[edge.from]) downstreamMap[edge.from] = [];
        downstreamMap[edge.from].push({ to: edge.to, isThird: Boolean(edge.is_third) });
    });

    const collectAncestors = (num, set) => {
        (upstreamMap[num] || []).forEach((parent) => {
            if (!set.has(parent)) {
                set.add(parent);
                collectAncestors(parent, set);
            }
        });
    };

    const collectDescendants = (num, set) => {
        (downstreamMap[num] || []).forEach(({ to, isThird }) => {
            // Prioritize main Final road unless user explicitly focused Match #143
            if (isThird && num !== 143) return;
            if (!set.has(to)) {
                set.add(to);
                collectDescendants(to, set);
            }
        });
    };

    return {
        // View & Theme State (auto-select mobile-friendly 'rounds' on narrow screens)
        viewMode: window.innerWidth < 768 ? 'rounds' : 'canvas', // 'canvas' | 'rounds'
        theme: 'dark', // 'dark' | 'light'
        activeRound: 'preliminary',
        isFullscreen: false,

        // Transform State
        scale: 0.6,
        tx: 0,
        ty: 0,
        minScale: 0.32,
        maxScale: 1.5,
        isPanning: false,
        isAnimating: false,
        dragMoved: false,
        startX: 0,
        startY: 0,
        originTx: 0,
        originTy: 0,

        // Interactive Highlight & Inspector State
        hoveredMatch: null,
        lockedMatch: null,
        selectedMatch: null,
        searchQuery: '',
        searchOpen: false,

        // Data
        matches,
        edges,
        canvasW,
        canvasH,
        isAdmin: Boolean(config.isAdmin),

        init() {
            this.$nextTick(() => {
                this.fitToScreen(false);
                if (window.lucide) window.lucide.createIcons();
            });

            window.addEventListener('resize', () => {
                if (this.viewMode === 'canvas') {
                    this.fitToScreen(false);
                }
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (this.selectedMatch) {
                        this.selectedMatch = null;
                    } else if (this.lockedMatch) {
                        this.lockedMatch = null;
                    } else if (this.isFullscreen) {
                        this.isFullscreen = false;
                        this.$nextTick(() => this.fitToScreen(true));
                    }
                }
            });
        },

        // --- Computed Focus / Path Tracing ---
        get activeMatchNumber() {
            return this.hoveredMatch || this.lockedMatch || this.selectedMatch || null;
        },

        get activePathSet() {
            const num = this.activeMatchNumber;
            if (!num) return new Set();

            const set = new Set([num]);
            collectAncestors(num, set);
            collectDescendants(num, set);
            return set;
        },

        get hasFocus() {
            return this.activeMatchNumber !== null;
        },

        isCardInPath(num) {
            return this.activePathSet.has(num);
        },

        isWireActive(from, to) {
            if (!this.hasFocus) return false;
            const path = this.activePathSet;
            return path.has(from) && path.has(to);
        },

        get selectedMatchData() {
            return this.selectedMatch ? this.matches[this.selectedMatch] || null : null;
        },

        get searchResults() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return [];

            return Object.values(this.matches)
                .filter((m) => {
                    const hay = `#${m.number} match ${m.number} ${m.home_name} ${m.away_name} ${m.phase_label}`.toLowerCase();
                    return hay.includes(q);
                })
                .slice(0, 8);
        },

        get roundList() {
            return [
                { key: 'preliminary', label: 'Laga Awal', range: '#109–#112' },
                { key: 'round_of_32', label: '32 Besar', range: '#113–#128' },
                { key: 'round_of_16', label: '16 Besar', range: '#129–#136' },
                { key: 'quarter_final', label: 'Perempat Final', range: '#137–#140' },
                { key: 'semi_final', label: 'Semifinal', range: '#141–#142' },
                { key: 'finals', label: 'Final & Juara 3', range: '#143–#144' },
            ];
        },

        get matchesInActiveRound() {
            return Object.values(this.matches)
                .filter((m) => {
                    if (this.activeRound === 'finals') {
                        return m.phase_key === 'final' || m.phase_key === 'third_place';
                    }
                    return m.phase_key === this.activeRound;
                })
                .sort((a, b) => a.number - b.number);
        },

        // --- Camera Controls ---
        get canvasTransform() {
            return `translate3d(${this.tx.toFixed(1)}px, ${this.ty.toFixed(1)}px, 0) scale(${this.scale.toFixed(4)})`;
        },

        animateCamera(targetScale, targetTx, targetTy, animate = true) {
            this.isAnimating = animate;
            this.scale = Math.min(this.maxScale, Math.max(this.minScale, targetScale));
            this.tx = targetTx;
            this.ty = targetTy;

            if (animate) {
                window.clearTimeout(this._animTimer);
                this._animTimer = window.setTimeout(() => {
                    this.isAnimating = false;
                }, 440);
            }
        },

        fitToScreen(animate = true) {
            const stage = this.$refs.stage;
            if (!stage) return;

            const rect = stage.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const pad = 28;
            const scaleX = (rect.width - pad * 2) / this.canvasW;
            const scaleY = (rect.height - pad * 2) / this.canvasH;
            const fitScale = Math.max(this.minScale, Math.min(1.05, Math.min(scaleX, scaleY)));

            const tx = (rect.width - this.canvasW * fitScale) / 2;
            const ty = (rect.height - this.canvasH * fitScale) / 2;

            this.animateCamera(fitScale, tx, ty, animate);
        },

        focusRegion(region) {
            const stage = this.$refs.stage;
            if (!stage) return;
            const rect = stage.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            if (region === 'all') {
                this.fitToScreen(true);
                return;
            }

            let targetX = this.canvasW / 2;
            let targetY = this.canvasH / 2;
            let targetScale = Math.min(1.0, Math.max(0.68, rect.width / 1380));

            if (region === 'left') {
                targetX = 520;
                targetY = 540;
            } else if (region === 'center') {
                targetX = 1340;
                targetY = 525;
                targetScale = Math.min(1.15, Math.max(0.85, rect.width / 1080));
            } else if (region === 'right') {
                targetX = 2160;
                targetY = 540;
            }

            const tx = rect.width / 2 - targetX * targetScale;
            const ty = rect.height / 2 - targetY * targetScale;
            this.animateCamera(targetScale, tx, ty, true);
        },

        focusMatch(num, openInspector = false) {
            const m = this.matches[num];
            if (!m) return;

            this.lockedMatch = num;
            this.searchOpen = false;
            if (openInspector) {
                this.selectedMatch = num;
            }

            if (this.viewMode !== 'canvas') {
                this.viewMode = 'canvas';
            }

            this.$nextTick(() => {
                const stage = this.$refs.stage;
                if (!stage) return;
                const rect = stage.getBoundingClientRect();
                const targetScale = Math.min(1.1, Math.max(0.85, this.scale));
                const centerX = m.x + m.w / 2;
                const centerY = m.y + 46;
                const tx = rect.width / 2 - centerX * targetScale;
                const ty = rect.height / 2 - centerY * targetScale;
                this.animateCamera(targetScale, tx, ty, true);
            });
        },

        zoomBy(delta) {
            const stage = this.$refs.stage;
            if (!stage) return;
            const rect = stage.getBoundingClientRect();
            const nextScale = Math.min(this.maxScale, Math.max(this.minScale, Number((this.scale + delta).toFixed(2))));

            // Zoom centered around viewport midpoint
            const cx = rect.width / 2;
            const cy = rect.height / 2;
            const ratio = nextScale / this.scale;
            const nextTx = cx - (cx - this.tx) * ratio;
            const nextTy = cy - (cy - this.ty) * ratio;

            this.animateCamera(nextScale, nextTx, nextTy, true);
        },

        onWheel(e) {
            // Smooth zoom when holding Ctrl/Meta or pinching, otherwise let wheel pan smoothly
            const stage = this.$refs.stage;
            if (!stage) return;

            if (e.ctrlKey || e.metaKey) {
                e.preventDefault();
                const rect = stage.getBoundingClientRect();
                const pointerX = e.clientX - rect.left;
                const pointerY = e.clientY - rect.top;
                const factor = e.deltaY < 0 ? 1.12 : 0.89;
                const nextScale = Math.min(this.maxScale, Math.max(this.minScale, this.scale * factor));
                const ratio = nextScale / this.scale;

                this.isAnimating = false;
                this.tx = pointerX - (pointerX - this.tx) * ratio;
                this.ty = pointerY - (pointerY - this.ty) * ratio;
                this.scale = nextScale;
                return;
            }

            // Allow natural page scrolling unless Shift is held (horizontal pan)
            if (e.shiftKey) {
                e.preventDefault();
                this.isAnimating = false;
                this.tx -= e.deltaY;
            }
        },

        // --- Drag-to-Pan ---
        startPan(e) {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            if (e.target.closest('button, a, input')) return;

            this.isPanning = true;
            this.isAnimating = false;
            this.dragMoved = false;
            this.startX = e.clientX;
            this.startY = e.clientY;
            this.originTx = this.tx;
            this.originTy = this.ty;

            if (this.$refs.stage && this.$refs.stage.setPointerCapture) {
                try {
                    this.$refs.stage.setPointerCapture(e.pointerId);
                } catch (_) {
                    // ignore capture error
                }
            }
        },

        onPan(e) {
            if (!this.isPanning) return;
            const dx = e.clientX - this.startX;
            const dy = e.clientY - this.startY;
            if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                this.dragMoved = true;
            }
            this.tx = this.originTx + dx;
            this.ty = this.originTy + dy;
        },

        endPan(e) {
            if (!this.isPanning) return;
            this.isPanning = false;
            if (this.$refs.stage && this.$refs.stage.releasePointerCapture) {
                try {
                    this.$refs.stage.releasePointerCapture(e.pointerId);
                } catch (_) {
                    // ignore
                }
            }
        },

        openMatch(num) {
            if (this.dragMoved) return;
            this.lockedMatch = num;
            this.selectedMatch = num;
            this.$nextTick(() => window.lucide && window.lucide.createIcons());
        },

        clearFocus() {
            this.lockedMatch = null;
            this.hoveredMatch = null;
            this.selectedMatch = null;
            this.searchQuery = '';
        },

        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
            this.$nextTick(() => {
                this.fitToScreen(true);
                if (window.lucide) window.lucide.createIcons();
            });
        },

        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            this.$nextTick(() => window.lucide && window.lucide.createIcons());
        },
    };
}

window.bosfestBracket = createBracketController;

if (window.Alpine && typeof window.Alpine.data === 'function') {
    window.Alpine.data('bosfestBracket', createBracketController);
}

document.addEventListener('alpine:init', () => {
    if (window.Alpine) {
        window.Alpine.data('bosfestBracket', createBracketController);
    }
});
