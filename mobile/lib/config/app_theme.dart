import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// ThemeData Material 3 clair du projet — source : 12_DESIGN_SYSTEM.md §5.2.
/// Dérivé exclusivement des tokens sémantiques (P6, §3).
/// Les composants Material sont configurés, pas réinventés (§5.1).
/// Thème clair uniquement au MVP (§3.6).
class AppTheme {
  AppTheme._();

  static ThemeData get light {
    // 1. ColorScheme : seed documentée §5.2, puis surcharge des rôles sémantiques.
    final ColorScheme scheme =
        ColorScheme.fromSeed(
          seedColor: AppTokens.blue600,
          brightness: Brightness.light,
        ).copyWith(
          primary: AppTokens.actionPrimary,
          onPrimary: AppTokens.bgSurface,
          surface: AppTokens.bgSurface,
          onSurface: AppTokens.textPrimary,
          error: AppTokens.feedbackErrorText,
        );

    // 2. Échelle typographique mobile (§2.3) — base 16 px, police système (P9).
    final TextTheme textTheme = _buildTextTheme();

    // 3. ThemeData : les composants consomment scheme, textTheme et les tokens.
    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: AppTokens.bgPage,
      textTheme: textTheme,

      // AppBar : fond surface, texte primary, élévation 0 (§5.2).
      appBarTheme: AppBarTheme(
        backgroundColor: AppTokens.bgSurface,
        foregroundColor: AppTokens.textPrimary,
        elevation: 0,
        scrolledUnderElevation: 0, // fond constant même au scroll (§5.2)
        centerTitle: false,
        titleTextStyle: textTheme.titleLarge,
      ),

      // Carte : fond surface, rayon md, élévation 0, bordure fine (§5.2).
      cardTheme: CardThemeData(
        color: AppTokens.bgSurface,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusMd),
          side: const BorderSide(
            color: AppTokens.borderDefault,
            width: AppTokens.borderWidthThin,
          ),
        ),
      ),

      // Bouton primaire : Bleu Roi, hauteur min 44 (P8), rayon md (§4.5, §5.2).
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppTokens.actionPrimary,
          foregroundColor: AppTokens.bgSurface,
          minimumSize: const Size.fromHeight(AppTokens.controlLg),
          padding: const EdgeInsets.symmetric(horizontal: AppTokens.space4),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTokens.radiusMd),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),

      // Bouton secondaire (§4.5) : fond transparent (défaut Material),
      // bordure fine borderDefault, texte textPrimary.
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppTokens.textPrimary,
          minimumSize: const Size.fromHeight(AppTokens.controlLg),
          padding: const EdgeInsets.symmetric(horizontal: AppTokens.space4),
          side: const BorderSide(
            color: AppTokens.borderDefault,
            width: AppTokens.borderWidthThin,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTokens.radiusMd),
          ),
          textStyle: textTheme.labelLarge,
        ),
      ),

      // Champs (§4.6, §5.2) : label au-dessus (P8), bordure default,
      // focus actionPrimary (anneau 2 px), erreur feedbackErrorText.
      inputDecorationTheme: InputDecorationTheme(
        floatingLabelBehavior: FloatingLabelBehavior.always,
        labelStyle: textTheme.bodyMedium,
        floatingLabelStyle: const TextStyle(
          color: AppTokens.actionPrimary,
          fontSize: AppTokens.fontSizeSm,
        ),
        hintStyle: textTheme.bodyMedium?.copyWith(color: AppTokens.textMuted),
        errorStyle: textTheme.bodySmall?.copyWith(
          color: AppTokens.feedbackErrorText,
        ),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: AppTokens.space3,
          vertical: AppTokens.space3,
        ),
        border: _inputBorder(
          AppTokens.borderDefault,
          AppTokens.borderWidthThin,
        ),
        enabledBorder: _inputBorder(
          AppTokens.borderDefault,
          AppTokens.borderWidthThin,
        ),
        focusedBorder: _inputBorder(
          AppTokens.actionPrimary,
          AppTokens.focusRing,
        ),
        errorBorder: _inputBorder(
          AppTokens.feedbackErrorText,
          AppTokens.borderWidthThin,
        ),
        focusedErrorBorder: _inputBorder(
          AppTokens.feedbackErrorText,
          AppTokens.focusRing,
        ),
      ),
    );
  }

  /// Bordure de champ unique (DRY) : rayon sm (§3.3), couleur/épaisseur variables.
  static OutlineInputBorder _inputBorder(Color color, double width) {
    return OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppTokens.radiusSm),
      borderSide: BorderSide(color: color, width: width),
    );
  }

  /// Échelle mobile §2.3 : base 16, lg 18, xl 22, sm 13, xs 12, 2xl 28, 3xl 36.
  /// Interlignage 1.5 (corps) / 1.2 (titres). Graisses 400/500/600.
  static TextTheme _buildTextTheme() {
    return const TextTheme(
      displayLarge: TextStyle(
        fontSize: AppTokens.fontSize3xl,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      displayMedium: TextStyle(
        fontSize: AppTokens.fontSize2xl,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      headlineMedium: TextStyle(
        fontSize: AppTokens.fontSizeXl,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      titleLarge: TextStyle(
        fontSize: AppTokens.fontSizeXl,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      titleMedium: TextStyle(
        fontSize: AppTokens.fontSizeLg,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      bodyLarge: TextStyle(
        fontSize: AppTokens.fontSizeBase,
        fontWeight: FontWeight.w400,
        height: AppTokens.lineHeightBody,
        color: AppTokens.textPrimary,
      ),
      bodyMedium: TextStyle(
        fontSize: AppTokens.fontSizeSm,
        fontWeight: FontWeight.w400,
        height: AppTokens.lineHeightBody,
        color: AppTokens.textSecondary,
      ),
      bodySmall: TextStyle(
        fontSize: AppTokens.fontSizeXs,
        fontWeight: FontWeight.w400,
        height: AppTokens.lineHeightBody,
        color: AppTokens.textMuted,
      ),
      labelLarge: TextStyle(
        fontSize: AppTokens.fontSizeBase,
        fontWeight: FontWeight.w600,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
      labelSmall: TextStyle(
        fontSize: AppTokens.fontSizeXs,
        fontWeight: FontWeight.w500,
        height: AppTokens.lineHeightTitle,
        color: AppTokens.textPrimary,
      ),
    );
  }
}
