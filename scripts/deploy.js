#!/usr/bin/env node

import { fileURLToPath } from "url";
import path from "path";
import {
  loadConfig,
  deployPwa,
  deployApi,
  showSummary,
} from "@astro-shared/deploy";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const projectRoot = path.dirname(__dirname);
const envPath = path.join(__dirname, "deploy.env");

const showHelp = () => {
  console.log("Deployment Tool\n");
  console.log("Usage: node scripts/deploy.js [OPTIONS]\n");
  console.log("Options:");
  console.log("  --pwa-only        Deploy only PWA components");
  console.log("  --api-only        Deploy only API components");
  console.log("  --include-vendor  Include vendor/ folder in API deployment");
  console.log("  --help, -h        Show this help\n");
  console.log("Examples:");
  console.log("  node scripts/deploy.js                    # Deploy both");
  console.log("  node scripts/deploy.js --pwa-only         # PWA only");
  console.log("  node scripts/deploy.js --api-only         # API only");
  console.log(
    "  node scripts/deploy.js --api-only --include-vendor  # API with vendor",
  );
};

const main = async () => {
  const args = process.argv.slice(2);
  const deployPwaFlag = !args.includes("--api-only");
  const deployApiFlag = !args.includes("--pwa-only");
  const includeVendor = args.includes("--include-vendor");

  if (args.includes("--help") || args.includes("-h")) {
    return showHelp();
  }

  try {
    const config = loadConfig(envPath);
    console.log(`🚀 Deploying to: ${config.user}@${config.host}\n`);

    if (deployPwaFlag) await deployPwa(config, projectRoot);
    if (deployApiFlag) await deployApi(config, projectRoot, includeVendor);
    showSummary(config, deployPwaFlag, deployApiFlag);
  } catch (error) {
    console.error(`❌ Deployment failed: ${error.message}`);
    process.exit(1);
  }
};

main().catch((error) => {
  console.error(`Fatal error: ${error.message}`);
  process.exit(1);
});
