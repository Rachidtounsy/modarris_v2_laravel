# تطبيق أندرويد (Trusted Web Activity)
يعرض https://modarris.net بلا شريط متصفح. مفتاح التوقيع خارج المستودع.

    MODARRIS_KEYSTORE_PROPERTIES=/path/keystore.properties ANDROID_HOME=/path/sdk gradle assembleRelease bundleRelease

بعد البناء: انسخ app-release.apk إلى `resources/apk/modarris.apk`، وارفع `versionCode` و`versionName` هنا و`AppController::VERSION`.
