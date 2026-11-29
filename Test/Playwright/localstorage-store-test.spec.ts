import {openTestPage} from '@loki/open-test-page';
import {test, expect} from '@loki/test';
import {configure, THEMES, waitForAlpineStores} from './helpers/configure';

declare const Alpine: any;

const STORAGE_KEY = 'mage-cache-storage';

for (const theme of THEMES) {
    test.describe(`Loki LocalStorage store (${theme})`, () => {
        test.beforeEach(async ({page}) => {
            await configure(page, {theme});
            await openTestPage(page, ['loki_base']);
            await waitForAlpineStores(page);
        });

        test('should set, get, remove and reset sections', async ({page}) => {
            const result = await page.evaluate(async (storageKey) => {
                const store = Alpine.store('LocalStorage');
                const section = {data_id: store.getCurrentTimestamp(), value: 'foo'};

                store.set('loki_test', section);
                const stored = JSON.parse(localStorage.getItem(storageKey) || '{}');
                const value = await store.get('loki_test');

                store.remove('loki_test');
                const afterRemove = JSON.parse(localStorage.getItem(storageKey) || '{}');

                store.set('loki_test', section);
                store.reset();

                return {
                    stored: stored.loki_test,
                    value: JSON.parse(JSON.stringify(value)),
                    afterRemove: afterRemove.loki_test,
                    afterReset: localStorage.getItem(storageKey),
                    dataAfterReset: JSON.parse(JSON.stringify(store.data)),
                };
            }, STORAGE_KEY);

            expect(result.stored.value).toBe('foo');
            expect(result.value.value).toBe('foo');
            expect(result.afterRemove).toBeUndefined();
            expect(result.afterReset).toBeNull();
            expect(result.dataAfterReset).toEqual({});
        });

        test('should purge expired sections on init', async ({page}) => {
            const result = await page.evaluate((storageKey) => {
                const store = Alpine.store('LocalStorage');
                const now = store.getCurrentTimestamp();
                localStorage.setItem(storageKey, JSON.stringify({
                    loki_expired: {data_id: now - store.sectionLifetime - 100},
                    loki_without_data_id: {foo: 'bar'},
                    loki_fresh: {data_id: now},
                }));

                store.init();

                return {
                    data: Object.keys(store.data),
                    stored: Object.keys(JSON.parse(localStorage.getItem(storageKey) || '{}')),
                };
            }, STORAGE_KEY);

            for (const keys of [result.data, result.stored]) {
                expect(keys).toContain('loki_fresh');
                expect(keys).not.toContain('loki_expired');
                expect(keys).not.toContain('loki_without_data_id');
            }
        });

        test('should purge sections invalidated by the section_data_ids cookie on init', async ({page}) => {
            const result = await page.evaluate((storageKey) => {
                const store = Alpine.store('LocalStorage');
                const now = store.getCurrentTimestamp();
                localStorage.setItem(storageKey, JSON.stringify({
                    loki_invalidated: {data_id: now - 10},
                    loki_unchanged: {data_id: now - 10},
                    loki_not_in_cookie: {data_id: now - 10},
                }));

                const cookieValue = encodeURIComponent(JSON.stringify({
                    loki_invalidated: now,
                    loki_unchanged: now - 10,
                }));
                document.cookie = 'section_data_ids=' + cookieValue + '; path=/';

                store.init();

                document.cookie = 'section_data_ids=; max-age=-1; path=/';

                return Object.keys(JSON.parse(localStorage.getItem(storageKey) || '{}'));
            }, STORAGE_KEY);

            expect(result).not.toContain('loki_invalidated');
            expect(result).toContain('loki_unchanged');
            expect(result).toContain('loki_not_in_cookie');
        });

        test('should not crash on invalid stored data', async ({page}) => {
            const result = await page.evaluate((storageKey) => {
                const store = Alpine.store('LocalStorage');
                const results: Record<string, unknown> = {};
                for (const value of ['null', 'not json', '"a string"']) {
                    (localStorage.setItem as any)(storageKey, value, true);
                    try {
                        store.init();
                        results[value] = JSON.parse(JSON.stringify(store.data));
                    } catch (e) {
                        results[value] = 'error: ' + (e as Error).message;
                    }
                }

                return results;
            }, STORAGE_KEY);

            expect(result).toEqual({'null': {}, 'not json': {}, '"a string"': {}});
        });

        test('should dispatch a localStorageUpdate event when setting the storage key', async ({page}) => {
            const detail = await page.evaluate((storageKey) => new Promise(resolve => {
                document.addEventListener('localStorageUpdate', (event: any) => resolve(event.detail), {once: true});
                localStorage.setItem(storageKey, '{}');
            }), STORAGE_KEY);

            expect(detail).toEqual({key: STORAGE_KEY, value: '{}'});
        });

        test('should not dispatch a localStorageUpdate event for other keys', async ({page}) => {
            const dispatched = await page.evaluate(() => {
                let dispatched = false;
                document.addEventListener('localStorageUpdate', () => dispatched = true, {once: true});
                localStorage.setItem('loki_test_key', 'loki_test_value');
                return dispatched || localStorage.getItem('loki_test_key') !== 'loki_test_value';
            });

            expect(dispatched).toBe(false);
        });

        test('should not expose a test helper globally', async ({page}) => {
            expect(await page.evaluate(() => typeof (window as any).localStorageTestMerge)).toBe('undefined');
        });

        test('should sync the store with updates of the storage key', async ({page}) => {
            const data = await page.evaluate((storageKey) => {
                localStorage.setItem(storageKey, JSON.stringify({loki_synced: {data_id: 1, foo: 'bar'}}));
                return JSON.parse(JSON.stringify(Alpine.store('LocalStorage').data));
            }, STORAGE_KEY);

            expect(data).toEqual({loki_synced: {data_id: 1, foo: 'bar'}});
        });

        test('should fetch an unknown section from the server', async ({page}) => {
            const requestPromise = page.waitForRequest(request => request.url().includes('customer/section/load')
                && request.url().includes('loki_unknown_section'));
            await page.evaluate(() => Alpine.store('LocalStorage').get('loki_unknown_section').catch(() => null));
            const request = await requestPromise;

            expect(new URL(request.url()).searchParams.get('sections')).toBe('loki_unknown_section');
        });
    });
}
