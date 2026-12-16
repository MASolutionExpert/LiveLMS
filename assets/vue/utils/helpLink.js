const DOCS_BASE_URL = "https://github.com/MASolutionExpert/LiveLMS/tree/main/docs"

/**
 * Resolves a useful first-party documentation page for the current area.
 * Detailed audience- and tool-specific guides will be added as those workflows are modernized.
 */
export function resolveHelpUrl(path, { isAdmin = false } = {}) {
  const currentPath = typeof path === "string" ? path : ""

  if (isAdmin || /^\/(?:admin|main\/admin)(?:\/|$)/.test(currentPath)) {
    return `${DOCS_BASE_URL}/ARCHITECTURE.md`
  }

  return `${DOCS_BASE_URL}/INSTALLATION.md`
}
