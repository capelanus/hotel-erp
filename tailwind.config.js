import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['DM Sans', ...defaultTheme.fontFamily.sans],
                serif: ['Cormorant Garamond', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                sage: {
                    DEFAULT: '#6F7D5C',
                    dark: '#556248',
                    light: '#8B9A72',
                    muted: '#4A5540',
                },
                cream: {
                    DEFAULT: '#F5EFE6',
                    dark: '#EDE3D4',
                    muted: '#E3D5C4',
                },
                brass: {
                    DEFAULT: '#B8935A',
                    dark: '#9A7A48',
                    light: '#D4AA6E',
                },
                espresso: '#1E1407',
                mocha: '#4A3728',
                dust: '#9B8C7A',
                sand: '#DDD0C0',
                parchment: '#FDFAF5',
            },
        },
    },

    plugins: [forms],
};
