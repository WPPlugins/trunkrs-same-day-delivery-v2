const path = require('path')
const { DefinePlugin, NormalModuleReplacementPlugin } = require('webpack')
const dotenv = require('dotenv')

dotenv.config()

const defaultConfig = require('@wordpress/scripts/config/webpack.config')
const WooCommerceDependencyExtractionWebpackPlugin = require('@woocommerce/dependency-extraction-webpack-plugin')
const CopyPlugin = require("copy-webpack-plugin")

const allowedPrefixes = ['AUTH0', 'TRUNKRS']
const definePublicEnvironment = () => {
  const variables = Object.keys(process.env)

  const allowedVars = variables.reduce(
    (vars, currentVar) => {
      const isAllowed = allowedPrefixes.some(prefix => currentVar.startsWith(prefix))
      if (isAllowed) {
        vars[currentVar] = process.env[currentVar]
      }

      return vars
    },
    { NODE_ENV: process.env.NODE_ENV },
  )

  return JSON.stringify(allowedVars)
}

module.exports = {
  ...defaultConfig,

  entry: {
    admin: './assets/admin.ts',
    checkout: './assets/checkout.ts',
  },

  externals: {
    'react': 'React',
    'react-dom': 'ReactDOM',
  },

  module: {
    ...defaultConfig.module,
    rules: [
      ...defaultConfig.module.rules,
      {
        test: /\.tsx?$/,
        use: 'ts-loader',
        exclude: /node_modules/,
      },
      {
        // auth0-js' source is marked "type": "module" but mixes ES imports
        // without extensions with CommonJS (version.js), so parse it loosely.
        test: /\.js$/,
        include: path.resolve(__dirname, 'node_modules/auth0-js/src'),
        type: 'javascript/auto',
        resolve: { fullySpecified: false },
      },
    ]
  },

  resolve: {
    ...defaultConfig.resolve,
    alias: {
      ...defaultConfig.resolve?.alias,
      // Build auth0-js from its ES source instead of the prebuilt bundle, so the
      // captcha module can be swapped out below.
      'auth0-js$': path.resolve(__dirname, 'node_modules/auth0-js/src/index.js'),
    },
    extensions: [
      ".tsx",
      ".ts",
      ".js",
      ".jsx",
      ".svg",
    ],
  },

  plugins: [
    ...defaultConfig.plugins.filter(
      (plugin) =>
        plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
    ),
    new DefinePlugin({
      'process.env': definePublicEnvironment(),
    }),
    new WooCommerceDependencyExtractionWebpackPlugin(),
    // auth0-js' embedded captcha loads widgets from third-party CDNs. The plugin
    // only uses the hosted login page, so the module is replaced by a stub.
    new NormalModuleReplacementPlugin(
      /[\\/]auth0-js[\\/]src[\\/]web-auth[\\/]captcha(\.js)?$/,
      path.resolve(__dirname, 'assets/shared/auth0-captcha-stub.js'),
    ),
    new CopyPlugin({
      patterns: [
        {
          from: "assets/icons/**",
          to: "icons/[name][ext]",
        },
      ],
    })
  ],
}
