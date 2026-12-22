import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './packages/**/*.blade.php',
        './packages/**/*.php',
        './app/**/*.php',
        "./app/Livewire/**/*" + ".php",
        "./vendor/power-components/livewire-powergrid/resources/views/**/*.php",
        "./app/PowerGridThemes/DefaultTheme.php",
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['SG Kara', 'sgkara', 'Tahoma', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                kp: {
                    // Brand — سبز سپیدار (مطابق sepidarsystem.com)
                    green: {
                        950: '#042530', // تیره‌تیل سپیدار
                        900: '#076E57', // سبز اصلی سپیدار
                        800: '#0A8570', // سبز ثانویه
                        700: '#0D9A7F', // هاور سبز روشن‌تر
                        100: '#EDFAF3', // سطح سبز خیلی روشن
                        50:  '#F2F9F6',
                    },
                    gold: {
                        600: '#556C11', // اکسنت سبز تیره سپیدار
                        500: '#93B029', // اکسنت لایم سپیدار
                        400: '#B2D235', // لایم روشن
                        soft: '#EDFAF3',
                    },
                    bg: '#F7FBF9', // پس‌زمینه اصلی
                    text: {
                        900: '#13141C', // متن اصلی
                        500: '#454C59', // متن ثانویه
                    },
                    border: {
                        DEFAULT: '#DCE8E3', // خطوط و Border
                        strong: '#C5D6CF',
                    },
                    danger: '#B84B42',
                    warning: '#748E1D',
                    success: '#076E57',
                    white: '#FFFFFF',
                },
            },
            borderRadius: {
                kp: '0.75rem',
                kpXL: '1rem',
            },
            boxShadow: {
                kp: '0 8px 30px rgba(4, 37, 48, 0.08)',
                kpXL: '0 12px 40px rgba(4, 37, 48, 0.12)',
                'kp-sm': '0 1px 2px rgba(4, 37, 48, 0.05)',
            },
            animation: {
                'kp-fade-in': 'fadeIn 220ms ease-out forwards',
                'kp-slide-up': 'slideUp 300ms ease-out forwards',
            },
            keyframes: {
                fadeIn: {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                slideUp: {
                    '0%': { opacity: '0', transform: 'translateY(10px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
            },
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
    ],
};
