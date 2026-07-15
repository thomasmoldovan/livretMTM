/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './views/**/*.php',
        './src/**/*.php',
        './public/assets/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                // ICF branding (Appendix E)
                navy: '#1F3864', // section headers
                icf: {
                    pale: '#D6E0F0', // sub-section bands
                    accent: '#2E75B6', // module numbers / checkboxes
                    cream: '#FDF6DD', // "problématique retenue" box
                },
            },
            fontFamily: {
                sans: ['Calibri', 'Segoe UI', 'system-ui', 'ui-sans-serif', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
