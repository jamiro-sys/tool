/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                // FCM-Styleguide (abgestimmt auf fcmuensterlingen.ch): nur diese fuenf Farben plus Weiss.
                // Die Namen der Klassen bleiben aus Kompatibilitaet (gespeicherte Bausteine), die Werte sind neu:
                // nacht = Anthrazit, kreide = Hellgrau, gelb = Rosé, beton = Schiefergrau.
                rot: { DEFAULT: '#B8161C', dunkel: '#9A1218', hell: '#F3DCDD' },
                kreide: '#F2F3F5',
                nacht: { DEFAULT: '#141617', hell: '#2E3133' },
                gelb: '#DAB5BB',
                beton: { DEFAULT: '#4A4E57', hell: '#E2E4E8' },
                anthrazit: { DEFAULT: '#141617', hell: '#2E3133' },
                hellgrau: '#F2F3F5',
                rose: '#DAB5BB',
                schiefer: '#4A4E57',
            },
            fontFamily: {
                // Fliesstext Barlow Condensed, Titel und Labels Rubik Bold
                sans: ['"Barlow Condensed"', 'Arial', 'sans-serif'],
                titel: ['Rubik', 'Arial', 'sans-serif'],
            },
            // Barlow Condensed ist schmal: Fliesstext eine Stufe groesser als gewohnt
            fontSize: {
                xs: ['0.84rem', { lineHeight: '1.15rem' }],
                sm: ['0.96rem', { lineHeight: '1.35rem' }],
                base: ['1.1rem', { lineHeight: '1.6rem' }],
                lg: ['1.22rem', { lineHeight: '1.75rem' }],
            },
            letterSpacing: {
                label: '0.08em',
                weit: '0.14em',
            },
            borderRadius: {
                DEFAULT: '2px',
            },
            boxShadow: {
                none: 'none',
            },
            keyframes: {
                haken: { '0%': { strokeDashoffset: '24' }, '100%': { strokeDashoffset: '0' } },
                einblenden: { '0%': { opacity: 0, transform: 'translateY(6px)' }, '100%': { opacity: 1, transform: 'none' } },
                puls: { '0%,100%': { transform: 'scale(1)' }, '50%': { transform: 'scale(1.15)' } },
            },
            animation: {
                haken: 'haken .35s ease-out forwards',
                einblenden: 'einblenden .35s ease-out both',
                puls: 'puls .4s ease-out',
            },
        },
    },
    plugins: [],
};
