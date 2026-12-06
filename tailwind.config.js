import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#FFF7ED',
                    100: '#FFEDD5',
                    200: '#FED7AA',
                    300: '#FDBA74',
                    400: '#FB923C',
                    500: '#F97316',
                    600: '#EA580C',
                    700: '#C2410C',
                    800: '#9A3412',
                    900: '#7C2D12',
                    950: '#431407',
                },
                navy: {
                    800: '#1E293B',
                    900: '#0F172A',
                    950: '#0B1120',
                },
                gray: {
                    750: '#273244',
                    850: '#161E2E',
                },
                slate: {
                    750: '#273549',
                    850: '#141D2F',
                },
            },
            fontFamily: {
                sans: ['Inter', 'Kantumruy Pro', 'Noto Sans Khmer', 'Battambang', ...defaultTheme.fontFamily.sans],
                khmer: ['Noto Sans Khmer', 'Kantumruy Pro', 'Battambang', 'sans-serif'],
            },
            boxShadow: {
                '2xs': '0 1px 1px 0 rgb(15 23 42 / 0.03)',
                'xs': '0 1px 2px 0 rgb(15 23 42 / 0.05)',
                'card': '0 1px 3px 0 rgb(15 23 42 / 0.05), 0 1px 2px -1px rgb(15 23 42 / 0.04)',
                'card-hover': '0 10px 25px -5px rgb(15 23 42 / 0.08), 0 4px 10px -4px rgb(15 23 42 / 0.04)',
            },
            spacing: {
                '0.2': '0.05rem',
            },
            scale: {
                '98': '0.98',
            },
        },
    },

    plugins: [forms],
};
