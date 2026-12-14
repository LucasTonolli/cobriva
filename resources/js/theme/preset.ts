import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';

/**
 * Cobriva preset: Aura customized with the tokens from docs/styleguide.md.
 * The primary scale is the brand scale (styleguide §3.2, plus 950).
 *
 * Dark values are defined for future use; dark mode is disabled in app.ts.
 */
export const CobrivaPreset = definePreset(Aura, {
    primitive: {
        borderRadius: {
            none: '0',
            xs: '4px',
            sm: '6px',
            md: '8px',
            lg: '12px',
            xl: '16px',
        },
    },
    semantic: {
        primary: {
            50: '#F0FDFA',
            100: '#CCFBF1',
            200: '#99F6E4',
            300: '#5EEAD4',
            400: '#2DD4BF',
            500: '#14B8A6',
            600: '#0D9488',
            700: '#0F766E',
            800: '#115E59',
            900: '#134E4A',
            950: '#042F2E',
            color: 'light-dark({primary.700}, {primary.300})',
            contrastColor: 'light-dark(#ffffff, {primary.950})',
            hoverColor: 'light-dark({primary.800}, {primary.200})',
            activeColor: 'light-dark({primary.900}, {primary.100})',
        },
        surface: {
            0: '#ffffff',
            50: '{slate.50}',
            100: '{slate.100}',
            200: '{slate.200}',
            300: '{slate.300}',
            400: '{slate.400}',
            500: '{slate.500}',
            600: '{slate.600}',
            700: '{slate.700}',
            800: '{slate.800}',
            900: '{slate.900}',
            950: '{slate.950}',
        },
        focusRing: {
            width: '2px',
            style: 'solid',
            color: '{primary.color}',
            offset: '2px',
        },
        formField: {
            borderColor: 'light-dark({surface.500}, {surface.500})',
            hoverBorderColor: 'light-dark({surface.600}, {surface.400})',
        },
        text: {
            color: 'light-dark({surface.900}, {surface.50})',
            hoverColor: 'light-dark({surface.950}, {surface.0})',
            mutedColor: 'light-dark({surface.600}, {surface.300})',
            hoverMutedColor: 'light-dark({surface.700}, {surface.200})',
        },
    },
});
