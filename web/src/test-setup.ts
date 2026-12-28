import '@testing-library/jest-dom/vitest'
import { cleanup } from '@solidjs/testing-library'
import { afterEach } from 'vitest'

// The library only does this by itself when the test functions are global.
afterEach(cleanup)
