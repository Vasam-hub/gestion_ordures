import 'package:material_ui/material_ui.dart';

/// Design tokens du projet — source : 12_DESIGN_SYSTEM.md.
/// Ce fichier est le SEUL autorisé à contenir des valeurs brutes (Color(0xFF...)).
/// Les écrans et le thème consomment les tokens SÉMANTIQUES (§3, §9.2, P6).
class AppTokens {
  AppTokens._();

  // ── Couleurs primitives (§2.2) — ne pas utiliser directement dans les écrans ──
  static const Color slate50 = Color(0xFFF8FAFC);
  static const Color slate100 = Color(0xFFF1F5F9);
  static const Color slate200 = Color(0xFFE2E8F0);
  static const Color slate300 = Color(0xFFCBD5E1);
  static const Color slate500 = Color(0xFF64748B);
  static const Color slate600 = Color(0xFF475569);
  static const Color slate900 = Color(0xFF0F172A);
  static const Color white = Color(0xFFFFFFFF);

  static const Color blue50 = Color(0xFFEFF6FF);
  static const Color blue600 = Color(0xFF2563EB);
  static const Color blue700 = Color(0xFF1D4ED8);

  static const Color violet50 = Color(0xFFF5F3FF);
  static const Color violet700 = Color(0xFF6D28D9);
  static const Color amber50 = Color(0xFFFFFBEB);
  static const Color amber700 = Color(0xFFB45309);
  static const Color emerald50 = Color(0xFFECFDF5);
  static const Color emerald700 = Color(0xFF047857);
  static const Color rose50 = Color(0xFFFFF1F2);
  static const Color rose700 = Color(0xFFBE123C);

  // ── Couleurs sémantiques (§2.2) — ce que le code utilise ──
  static const Color bgPage = slate50;
  static const Color bgSurface = white;
  static const Color bgSubtle = slate100;
  static const Color textPrimary = slate900;
  static const Color textSecondary = slate600;
  static const Color textMuted = slate500;
  static const Color borderDefault = slate200;
  static const Color borderStrong = slate300;
  static const Color actionPrimary = blue600;
  static const Color actionPrimaryHover = blue700;
  static const Color actionPrimaryTint = blue50;
  static const Color statusEnAttenteBg = amber50;
  static const Color statusEnAttenteText = amber700;
  static const Color statusEnCoursBg = violet50;
  static const Color statusEnCoursText = violet700;
  static const Color statusCollecteBg = emerald50;
  static const Color statusCollecteText = emerald700;
  static const Color feedbackErrorBg = rose50;
  static const Color feedbackErrorText = rose700;

  // ── Espacement, base 4 px (§3.1) ──
  static const double space0 = 0;
  static const double space1 = 4;
  static const double space2 = 8;
  static const double space3 = 12;
  static const double space4 = 16;
  static const double space5 = 24;
  static const double space6 = 32;
  static const double space7 = 48;

  // ── Tailles de contrôle et layout (§3.2) ──
  static const double controlSm = 32;
  static const double controlMd = 36;
  static const double controlLg = 44; // cible tactile minimale mobile (P8)
  static const double focusRing = 2;
  static const double borderAccent = 3;
  static const double sidebarWidth = 240;
  static const double headerHeight = 56;
  static const double formMaxWidth = 480;

  // ── Rayons (§3.3) ──
  static const double radiusSm = 4;
  static const double radiusMd = 6;
  static const double radiusLg = 8;
  static const double radiusFull = 9999;

  // ── Bordures et ombres (§3.4) ──
  static const double borderWidthThin = 1;
  static const BoxShadow shadowSm = BoxShadow(
    color: Color(0x0F0F172A),
    offset: Offset(0, 1),
    blurRadius: 2,
  );
  static const BoxShadow shadowMd = BoxShadow(
    color: Color(0x140F172A),
    offset: Offset(0, 4),
    blurRadius: 12,
  );

  // ── Typographie, échelle mobile (§2.3) — base 16 px ──
  static const double fontSizeXs = 12;
  static const double fontSizeSm = 13;
  static const double fontSizeBase = 16;
  static const double fontSizeLg = 18;
  static const double fontSizeXl = 22;
  static const double fontSize2xl = 28;
  static const double fontSize3xl = 36;
  static const double lineHeightBody = 1.5;
  static const double lineHeightTitle = 1.2;

  // ── Tailles d'icônes (§2.4) ──
  static const double iconSm = 16; // inline dans un badge
  static const double iconMd = 20; // bouton, champ
  static const double iconLg = 24; // navigation, en-tête

  // ── Mouvement (§3.5) ──
  static const Duration motionFast = Duration(milliseconds: 100);
  static const Duration motionNormal = Duration(milliseconds: 200);
  static const Duration motionSlow = Duration(milliseconds: 350);
}
