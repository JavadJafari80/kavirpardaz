import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        "./app/Livewire/**/*" + ".php",
        "./vendor/power-components/livewire-powergrid/resources/views/**/*.php",
        "./app/PowerGridThemes/DefaultTheme.php",
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Vazirmatn', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                kp: {
                    // Brand — کویر پرداز ارگ (مطابق طرح مرجع)
                    green: {
                        950: '#123D32', // سبز تیره سایدبار
                        900: '#1D5948', // سبز اصلی
                        800: '#286653', // سبز ثانویه
                        700: '#2F7A63', // هاور سبز روشن‌تر
                        100: '#E8F0EC', // سطح سبز خیلی روشن
                        50:  '#EDF3F0',
                    },
                    gold: {
                        600: '#92701F', // طلایی تیره (متن روی سطح طلایی)
                        500: '#C8A24A', // طلایی اصلی — فقط تأکید ظریف
                        400: '#E2C778', // طلایی روشن
                        soft: '#F6F0E0',
                    },
                    bg: '#F7F8F5', // پس‌زمینه اصلی
                    text: {
                        900: '#202923', // متن اصلی
                        500: '#758078', // متن ثانویه
                    },
                    border: {
                        DEFAULT: '#E6EBE7', // خطوط و Border
                        strong: '#D3DAD5',
                    },
                    danger: '#B84B42',
                    warning: '#A66F1F',
                    success: '#267152',
                    white: '#FFFFFF',
                },
            },
            borderRadius: {
                kp: '0.75rem',
                kpXL: '1rem',
            },
            boxShadow: {
                kp: '0 8px 30px rgba(18, 61, 50, 0.06)',
                kpXL: '0 12px 40px rgba(18, 61, 50, 0.10)',
                'kp-sm': '0 1px 2px rgba(18, 61, 50, 0.05)',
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
