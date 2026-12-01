<script>

tailwind.config = {
    theme: {
        extend: {
            colors: {
                primary: '#bb0114',
                'primary-dark': '#1b1c1c',
                secondary: '#5f5e5e',
                surface: '#fbf9f8',
                'surface-container-lowest': '#ffffff',
                'on-surface': '#1b1c1c',
                'on-surface-variant': '#5f5e5e',
                'border-subtle': '#e6bdb8',
                background: '#fbf9f8',
                'on-background': '#1b1c1c',
            },
            fontFamily: {
                headline: ['Montserrat', 'sans-serif'],
                body: ['Lato', 'sans-serif'],
                label: ['Lato', 'sans-serif'],
                title: ['Montserrat', 'sans-serif'],
            },
            fontSize: {
                'headline-lg': ['2.5rem', { lineHeight: '1.15', fontWeight: '800' }],
                'headline-lg-mobile': ['1.85rem', { lineHeight: '1.2', fontWeight: '800' }],
                'headline-md': ['1.5rem', { lineHeight: '1.25', fontWeight: '700' }],
                'body-md': ['1rem', { lineHeight: '1.6' }],
                'label-md': ['0.875rem', { lineHeight: '1.4', fontWeight: '600' }],
            },
            maxWidth: {
                'container-max': '1280px',
            },
            spacing: {
                'margin-mobile': '1rem',
                'margin-desktop': '2rem',
            },
        },
    },
};
</script>
