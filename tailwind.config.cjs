/**
 * Builds public/css/site.css for the public website and dashboards.
 * After adding new Tailwind classes to Blade files, rebuild with:
 *   npm run build:css   (config: tailwind.config.cjs)
 */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Hanken Grotesk"', 'system-ui', 'sans-serif'],
                display: ['"Bricolage Grotesque"', '"Hanken Grotesk"', 'sans-serif'],
            },
            colors: {
                neem: { DEFAULT: '#123C30', 900: '#0C2A21', 800: '#123C30', 700: '#1A4D3E' },
                paper: '#F6F8F7',
                mist: '#DDE6E2',
                primary: {
                    50: '#EEF6F2', 100: '#D6EBE1', 200: '#AED6C4', 300: '#7DBBA1', 400: '#4C9C7E',
                    500: '#2C8264', 600: '#1F6B52', 700: '#195744', 800: '#154637', 900: '#123C30', 950: '#0A231C',
                },
                amber: {
                    50: '#FFF8E5', 100: '#FEEDBF', 200: '#FDDC85', 300: '#FBC94A', 400: '#F7B81F',
                    500: '#F2A900', 600: '#C98A00', 700: '#9C6A00', 800: '#704C00', 850: '#5E3F00', 900: '#4A3200', 950: '#2B1D00',
                },
                slate: {
                    50: '#F6F8F7', 100: '#EEF2F0', 150: '#E6ECE9', 200: '#DDE6E2', 300: '#C3D0CA', 400: '#9AA8A2',
                    500: '#6B7A74', 600: '#4F5D57', 700: '#3D4A45', 800: '#24312C', 900: '#163229', 950: '#0C2A21',
                    // In-between shades used by the dashboards (Tailwind doesn't ship these)
                    250: '#D0DBD6', 350: '#AEBCB6', 450: '#83918B', 650: '#465450', 750: '#2F3D38', 850: '#1C2B26',
                },
                darkslate: '#123C30',
            },
        },
    },
    plugins: [],
};
