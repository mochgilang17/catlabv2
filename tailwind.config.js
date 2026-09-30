import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy: {
                    50: '#f4f6fb',
                    100: '#e8edf6',
                    200: '#ccd7ea',
                    300: '#a3b7d6',
                    400: '#738fbd',
                    500: '#5270a5',
                    600: '#405a8a',
                    700: '#354a70',
                    800: '#2f405e',
                    900: '#1e2a40',
                    950: '#141c2b',
                },
                brand: {
                    50: '#eff5ff',
                    100: '#dbe8fe',
                    200: '#bfd7fe',
                    300: '#93bbfd',
                    400: '#6096fa',
                    500: '#3b76f6',
                    600: '#2559eb',
                    700: '#1d45d8',
                    800: '#1e3aaf',
                    900: '#1e3589',
                },
            },
            boxShadow: {
                card: '0 1px 2px 0 rgba(16, 24, 40, 0.04), 0 1px 3px 0 rgba(16, 24, 40, 0.06)',
                dropdown: '0 4px 12px -2px rgba(16, 24, 40, 0.12)',
            },
            borderRadius: {
                xl: '0.75rem',
                '2xl': '1rem',
            },
        },
    },

    plugins: [forms],
};
