import defaultTheme from 'tailwindcss/defaultTheme';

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
                paper: '#F7F7F3',
                surface: { DEFAULT: '#FFFFFF', 2: '#F0F1EA' },
                forest: { DEFAULT: '#34483B', 700: '#2A3B30', 50: '#E9EEE8' },
                sage: '#899989',
                ink: { DEFAULT: '#252925', 2: '#5F655D', 3: '#93978F' },
                line: '#E5E6DF',
                accent: { DEFAULT: '#A58A69', 50: '#F4EEE6' },
                night: { DEFAULT: '#191D1A', 2: '#252B26', 3: '#313932', text: '#ECEDE6', muted: '#A9AEA5' },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                serif: ['Literata', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            boxShadow: {
                soft: '0 1px 2px rgba(37,41,37,.04), 0 4px 16px rgba(37,41,37,.06)',
                book: '0 1px 1px rgba(37,41,37,.08), 0 8px 24px -6px rgba(37,41,37,.22)',
            },
            borderRadius: { xl: '0.875rem' },
        },
    },
    plugins: [],
};
