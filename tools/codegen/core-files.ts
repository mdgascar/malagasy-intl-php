/** The generated files shared by every module: src/ErrorCode.php and src/SpecVersion.php. */
import type { ErrorDefinition } from "../lib/spec-files.ts";
import {
  INDENT,
  ROOT_NAMESPACE,
  constantCase,
  phpFile,
  phpString,
} from "./emit-literals.ts";

export function errorCodeFile(errors: readonly ErrorDefinition[]): string {
  const cases = errors.map(
    (error) =>
      `${INDENT}/** ${error.description} */\n${INDENT}case ${constantCase(error.code)} = ${phpString(error.code)};`,
  );
  const messages = errors
    .map((error) => `${INDENT.repeat(3)}self::${constantCase(error.code)} => [${Object.entries(error.messages).map(([locale, text]) => `${phpString(locale)} => ${phpString(text)}`).join(", ")}],`)
    .join("\n");
  const describe = `${INDENT}/**
${INDENT} * A message for the end user of a form, in their language.
${INDENT} *
${INDENT} * Example: \`ErrorCode::InvalidFormat->describe(MessageLocale::French)\` returns a sentence in French.
${INDENT} */
${INDENT}public function describe(MessageLocale $locale = MessageLocale::English): string
${INDENT}{
${INDENT.repeat(2)}$messages = match ($this) {
${messages}
${INDENT.repeat(2)}};

${INDENT.repeat(2)}return $messages[$locale->value];
${INDENT}}`;
  return phpFile(
    ROOT_NAMESPACE,
    `/**\n * Error code shared by every malagasy-intl language port.\n */\nenum ErrorCode: string\n{\n${cases.join("\n\n")}\n\n${describe}\n}`,
  );
}

export function specFile(specVersion: string): string {
  return phpFile(
    ROOT_NAMESPACE,
    `/**\n * The shared spec this package implements.\n */\nfinal class SpecVersion\n{\n${INDENT}public const string VERSION = ${phpString(specVersion)};\n}`,
  );
}
