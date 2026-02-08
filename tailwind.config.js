import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: { 
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    DEFAULT: '#003366',
                    dark: '#002244',
                    light: '#00509e',
                },
                secondary: {
                    DEFAULT: '#00509e',
                    dark: '#003366',
                    light: '#0066cc',
                },
                accent: '#eef4ff',
                background: '#f5f7fb',
            },
        },
    },

    plugins: [forms],
};
