import { test, expect } from '@playwright/test';
import { mkdir } from 'fs/promises';

const BASE_URL = 'http://localhost';
const SCREENSHOTS_DIR = './screenshots';

test.beforeAll(async () => {
  await mkdir(SCREENSHOTS_DIR, { recursive: true });
});

test('01 - Super Admin Login Page', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/01-super-admin-login.png`, fullPage: true });
});

test('02 - Super Admin Dashboard (authenticated)', async ({ page }) => {
  // Login first
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.waitForLoadState('networkidle');
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(1000);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/02-super-admin-dashboard.png`, fullPage: true });
});

test('03 - Tenant List (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/tenants`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/03-tenant-list.png`, fullPage: true });
});

test('04 - Create Tenant (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/tenants/create`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/04-create-tenant.png`, fullPage: true });
});

test('05 - Domain Management (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/domains`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/05-domain-management.png`, fullPage: true });
});

test('06 - Subscription Management (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/subscriptions`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/06-subscription-management.png`, fullPage: true });
});

test('07 - User Management (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/users`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/07-user-management.png`, fullPage: true });
});

test('08 - Feature Flag Matrix (authenticated)', async ({ page }) => {
  await page.goto(`${BASE_URL}/super-admin/login`);
  await page.fill('input[name="email"]', 'superadmin@desaetam.id');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  
  await page.goto(`${BASE_URL}/super-admin/features`);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(500);
  await page.screenshot({ path: `${SCREENSHOTS_DIR}/08-feature-matrix.png`, fullPage: true });
});
