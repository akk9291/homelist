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
                neem: { DEFAULT: '#13213C', 900: '#0C1628', 800: '#13213C', 700: '#1D2F52' },
                paper: '#F5F7FA',
                mist: '#DCE2EC',
                primary: {
                    50: '#EEF2F8', 100: '#D9E1EE', 200: '#B3C2DB', 300: '#8AA0C4', 400: '#5E7BA8',
                    500: '#3D5A8A', 600: '#13213C', 700: '#0F1A30', 800: '#0C1628', 900: '#0A1222', 950: '#060B16',
                },
                amber: {
                    50: '#FFF8E5', 100: '#FEEDBF', 200: '#FDDC85', 300: '#FBC94A', 400: '#F7B81F',
                    500: '#F2A900', 600: '#C98A00', 700: '#9C6A00', 800: '#704C00', 850: '#5E3F00', 900: '#4A3200', 950: '#2B1D00',
                },
                slate: {
                    50: '#F5F7FA', 100: '#EDF0F5', 150: '#E5E9F0', 200: '#DCE2EC', 300: '#C2CBD9', 400: '#98A3B5',
                    500: '#667189', 600: '#4D586E', 700: '#3A4459', 800: '#232C3F', 900: '#17203A', 950: '#0C1628',
                    // In-between shades used by the dashboards (Tailwind doesn't ship these)
                    250: '#CFD6E2', 350: '#ADB7C7', 450: '#828CA0', 650: '#444E63', 750: '#2E374B', 850: '#1B2335',
                },
                darkslate: '#13213C',
            },
        },
    },
    plugins: [],
};
