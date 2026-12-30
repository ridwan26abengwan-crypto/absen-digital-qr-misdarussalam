{{-- Hides entrance targets before first paint; the timeout shows them again if app.js never runs. --}}
<script>
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('motion-pending');
        setTimeout(() => document.documentElement.classList.remove('motion-pending'), 2500);
    }
</script>
