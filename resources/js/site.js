import Alpine from '@alpinejs/csp';

// Component files register their Alpine.data() entries on 'alpine:init'. The eager glob is turned into
// static imports, so every file has run before Alpine.start() below.
import.meta.glob('./components/*.js', { eager: true });

window.Alpine = Alpine;

Alpine.start();
