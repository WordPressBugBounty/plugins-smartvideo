declare module '@divi/data' {
	export function useSelect<T>(mapSelect: (select: (storeName: string) => any) => T, deps?: unknown[]): T;
}

declare module '@divi/dynamic-data' {
	export function useDynamicData(value: string): { resolvedValue: string | null };
}
