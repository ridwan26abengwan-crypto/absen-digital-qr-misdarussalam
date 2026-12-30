import { animate, inView } from 'motion';

const EASE = [0.22, 1, 0.36, 1];
const DURATION = 0.5;
const STEP = 0.07;

// Children that must never be animated: overlays, hidden Alpine blocks and non-visual nodes.
const isAnimatable = (el) =>
    !el.matches('script, style, template, input[type="hidden"], [x-cloak], .fixed') &&
    el.offsetParent !== null;

// A single wrapper (e.g. <div class="space-y-6">) is unwrapped, and grids animate card by card.
function collect(root) {
    let children = [...root.children].filter(isAnimatable);
    while (children.length === 1 && children[0].children.length > 1 && !children[0].matches('table, form')) {
        children = [...children[0].children].filter(isAnimatable);
    }

    return children.flatMap((el) => {
        if (!el.classList.contains('grid')) return [el];
        const cards = [...el.children].filter(isAnimatable);
        return cards.length ? cards : [el];
    });
}

function enter(el, delay) {
    el.style.opacity = '0';
    const x = Number(el.dataset.enterX ?? 0);
    const y = Number(el.dataset.enterY ?? (x ? 0 : 18));

    // Motion ends on `transform: none`, so `position: fixed` modals inside are not trapped afterwards.
    animate(el, { opacity: [0, 1], x: [x, 0], y: [y, 0] }, { duration: DURATION, delay, ease: EASE });
}

export function initEntranceAnimations() {
    const root = document.documentElement;
    if (!root.classList.contains('motion-pending')) return;

    const marked = [...document.querySelectorAll('[data-enter]')].filter(isAnimatable);
    const main = document.querySelector('[data-enter-root]');
    const targets = marked.length ? marked : main ? collect(main) : [];

    // Elements on screen are staggered now; the rest wait until they are scrolled to.
    let index = 0;
    targets.forEach((el) => {
        if (el.getBoundingClientRect().top < window.innerHeight) {
            enter(el, Math.min(index++, 10) * STEP);
            return;
        }
        el.style.opacity = '0';
        inView(el, () => enter(el, 0), { amount: 'some' });
    });

    root.classList.remove('motion-pending');
}
