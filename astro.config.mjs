// @ts-check
import { defineConfig } from 'astro/config';
import tailwindcss from '@tailwindcss/vite';
import sitemap from '@astrojs/sitemap';
import icon from 'astro-icon';
import rehypeAutolinkHeadings from 'rehype-autolink-headings';
import rehypeExternalLinks from 'rehype-external-links';
import rehypeSlug from 'rehype-slug';

// https://astro.build/config
export default defineConfig({
  site: "https://your-domain.com", // Update with your domain
  integrations: [
    sitemap({
      changefreq: "weekly",
      priority: 0.7,
      lastmod: new Date(),
      filter: (page) => !page.includes("/404"),
    }),
    icon({
      include: {
        solar: ["*"],
      },
    }),
  ],
  markdown: {
    rehypePlugins: [
      // Add IDs to headings first
      rehypeSlug,
      // Then add anchor links to headings
      [
        rehypeAutolinkHeadings,
        {
          behavior: "wrap",
          properties: {
            className: "heading-link",
          },
        },
      ],
      // Handle external links
      [
        rehypeExternalLinks,
        {
          content: {
            type: "raw",
            value:
              ' <svg style="top:-6px" class="relative inline h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 5H8.2C7.0799 5 6.51984 5 6.09202 5.21799C5.71569 5.40973 5.40973 5.71569 5.21799 6.09202C5 6.51984 5 7.0799 5 8.2V15.8C5 16.9201 5 17.4802 5.21799 17.908C5.40973 18.2843 5.71569 18.5903 6.09202 18.782C6.51984 19 7.0799 19 8.2 19H15.8C16.9201 19 17.4802 19 17.908 18.782C18.2843 18.5903 18.5903 18.2843 18.782 17.908C19 17.4802 19 16.9201 19 15.8V14M20 9V4M20 4H15M20 4L13 11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
          },
          target: "_blank",
          rel: ["noopener", "noreferrer"],
        },
      ],
    ],
  },
  output: "static",
  build: {
    assets: "assets",
    inlineStylesheets: "always", // Inline critical CSS to reduce render blocking
    assetsPrefix: "/",
  },
  prefetch: {
    prefetchAll: true,
    defaultStrategy: "viewport",
  },
  vite: {
    plugins: [tailwindcss()],
    ssr: {
      external: ["svgo"],
    },
    build: {
      cssMinify: true,
      // Enable asset optimization
      assetsInlineLimit: 4096, // Inline assets smaller than 4kb
      rollupOptions: {
        output: {
          manualChunks: (id) => {
            // Split vendor libraries into separate chunks
            if (id.includes("node_modules")) {
              if (id.includes("astro")) {
                return "astro";
              }
              return "vendor";
            }
          },
          // Better asset naming for cache busting
          assetFileNames: (assetInfo) => {
            if (!assetInfo.name) {
              return `assets/[name].[hash][extname]`;
            }
            const info = assetInfo.name.split(".");
            const ext = info[info.length - 1];
            if (
              /\.(png|jpe?g|svg|gif|tiff|bmp|ico|webp)$/i.test(assetInfo.name)
            ) {
              return `images/[name].[hash][extname]`;
            }
            if (/\.(css)$/i.test(assetInfo.name)) {
              return `css/[name].[hash][extname]`;
            }
            return `assets/[name].[hash][extname]`;
          },
          chunkFileNames: "js/[name].[hash].js",
          entryFileNames: "js/[name].[hash].js",
        },
      },
    },
    css: {
      devSourcemap: false,
    },
  },
});
