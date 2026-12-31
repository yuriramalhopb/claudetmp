#!/usr/bin/env bash
# Gera saida/meu-rastreador.apk no Ubuntu/Debian, sem o Android Studio.
#   sudo apt install aapt apksigner zipalign dalvik-exchange openjdk-17-jdk-headless
# A chave de assinatura fica em ~/.meu-rastreador.keystore: guarde-a, pois
# atualizações do app só instalam por cima se assinadas com a mesma chave.
set -euo pipefail
cd "$(dirname "$0")"
JAR=${ANDROID_JAR:-$HOME/.cache/android-all-14.jar}
if [ ! -f "$JAR" ]; then
    mkdir -p "$(dirname "$JAR")"
    curl -fL -o "$JAR" https://repo1.maven.org/maven2/org/robolectric/android-all/14-robolectric-10818077/android-all-14-robolectric-10818077.jar
fi
CHAVE=${CHAVE:-$HOME/.meu-rastreador.keystore}
SENHA_CHAVE=${SENHA_CHAVE:-android}
[ -f "$CHAVE" ] || keytool -genkeypair -keystore "$CHAVE" -alias app -keyalg RSA -keysize 2048 \
    -validity 10000 -storepass "$SENHA_CHAVE" -keypass "$SENHA_CHAVE" -dname "CN=Meu Rastreador"

B=$(mktemp -d)
trap 'rm -rf "$B"' EXIT
mkdir -p "$B/gen" "$B/classes" saida
aapt2 compile --dir res -o "$B/res.zip"
aapt2 link -o "$B/base.apk" -I "$JAR" --manifest AndroidManifest.xml --java "$B/gen" \
    --min-sdk-version 26 --target-sdk-version 34 --version-code 3 --version-name 1.2 "$B/res.zip"
javac -nowarn --release 8 -encoding UTF-8 -classpath "$JAR" -d "$B/classes" \
    $(find src "$B/gen" -name '*.java')
dalvik-exchange --dex --min-sdk-version=26 --output="$B/classes.dex" "$B/classes"
(cd "$B" && zip -q base.apk classes.dex)
zipalign -f 4 "$B/base.apk" "$B/alinhado.apk"
apksigner sign --ks "$CHAVE" --ks-pass "pass:$SENHA_CHAVE" --key-pass "pass:$SENHA_CHAVE" \
    --out saida/meu-rastreador.apk "$B/alinhado.apk"
rm -f saida/*.idsig
apksigner verify saida/meu-rastreador.apk
echo "Pronto: $(pwd)/saida/meu-rastreador.apk"
