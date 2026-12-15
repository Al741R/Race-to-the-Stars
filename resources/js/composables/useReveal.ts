import type { Directive } from 'vue';

/**
 * v-reveal: fades and slides an element in the first time it scrolls into
 * view. Respects "reduce motion" through the CSS in app.css.
 */
export const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        el.classList.add('reveal');
        el.style.transitionDelay = `${binding.value ?? 0}ms`;

        if (!('IntersectionObserver' in window)) {
            el.classList.add('reveal-in');

            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        el.classList.add('reveal-in');
                        observer.disconnect();
                    }
                }
            },
            { threshold: 0.15 },
        );

        observer.observe(el);
    },
};
