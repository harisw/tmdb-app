import pluginVue from 'eslint-plugin-vue'
import prettier from 'eslint-config-prettier'

export default [
    ...pluginVue.configs['flat/recommended'],
    {
        rules: {
            'no-console': 'warn',
            'vue/multi-word-component-names': 'off',
            'vue/no-unused-vars': 'error',
            'vue/require-default-prop': 'off',
        },
    },
    {
        files: ['resources/js/**/*.{js,vue}'],
        ignores: ['resources/js/utils/api.js', 'resources/js/bootstrap.js', 'resources/js/Composables/useGeoLocation.js'],
        rules: {
            'no-restricted-globals': [
                'error',
                { name: 'fetch', message: 'Call the server through resources/js/utils/api.js.' },
            ],
            'no-restricted-properties': [
                'error',
                { object: 'window', property: 'axios', message: 'Call the server through resources/js/utils/api.js.' },
            ],
            'no-restricted-imports': [
                'error',
                { paths: [{ name: 'axios', message: 'Call the server through resources/js/utils/api.js.' }] },
            ],
        },
    },
    prettier,
]
