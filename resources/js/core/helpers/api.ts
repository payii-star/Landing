/**
 * Shared helpers for resolving API & backend origin URLs without hardcoding IPs.
 * Priority:
 * 1. Explicit env var (VITE_API_URL / VITE_APP_API_URL) if set in .env
 * 2. Current browser origin (window.location.origin) so any host/IP works automatically
 */
export function getApiUrl(): string {
    const envUrl =
        import.meta.env.VITE_API_URL || import.meta.env.VITE_APP_API_URL;

    if (envUrl && String(envUrl).trim()) {
        return String(envUrl).trim().replace(/\/+$/, "");
    }

    if (typeof window !== "undefined" && window.location?.origin) {
        return `${window.location.origin}/api`;
    }

    return "/api";
}

export function getBackendOrigin(): string {
    return getApiUrl().replace(/\/api\/?$/, "");
}

export function getSignInUrl(): string {
    const envLoginUrl = import.meta.env.VITE_EPKL_LOGIN_URL;
    if (envLoginUrl && String(envLoginUrl).trim()) {
        return String(envLoginUrl).trim();
    }

    return `${getBackendOrigin()}/sign-in`;
}

export function resolveStorageUrl(rawPath?: string | null): string {
    if (!rawPath) return "";

    const pathStr = String(rawPath).trim();
    if (!pathStr) return "";

    if (/^(https?:)?\/\//i.test(pathStr) || pathStr.startsWith("data:")) {
        return pathStr;
    }

    const origin = getBackendOrigin();
    if (pathStr.startsWith("/media/") || pathStr.startsWith("/storage/")) {
        return `${origin}${pathStr}`;
    }

    const cleanPath = pathStr.replace(/^\/+/, "").replace(/^storage\//, "");
    return `${origin}/storage/${cleanPath}`;
}
