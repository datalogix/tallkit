import js from '@eslint/js'
import globals from 'globals'
import prettier from 'eslint-config-prettier/flat'

export default [
  {
    ignores: ['dist/**', 'vendor/**', 'node_modules/**']
  },
  js.configs.recommended,
  {
    files: ['resources/js/**/*.js'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: globals.browser
    },
    rules: {
      'no-empty': ['error', { allowEmptyCatch: true }],
      'no-unused-vars': [
        'error',
        {
          args: 'after-used',
          argsIgnorePattern: '^_',
          caughtErrors: 'none',
          ignoreRestSiblings: true
        }
      ]
    }
  },
  {
    files: ['*.config.js', '.claude/**/*.mjs', 'tests/js/**/*.js'],
    languageOptions: {
      globals: globals.node
    },
    rules: {
      'no-empty': ['error', { allowEmptyCatch: true }]
    }
  },
  {
    // Tests run in happy-dom where a file asks for it.
    files: ['tests/js/**/*.js'],
    languageOptions: {
      globals: globals.browser
    }
  },
  prettier,
  {
    // Prettier turns it off, but without semicolons it is what catches a line joined to the one above.
    rules: { 'no-unexpected-multiline': 'error' }
  }
]
