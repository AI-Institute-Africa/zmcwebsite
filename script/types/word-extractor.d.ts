declare module "word-extractor" {
  import type { Buffer } from "node:buffer";

  interface WordDocument {
    getBody(): string;
  }

  export default class WordExtractor {
    extract(source: Buffer | string): Promise<WordDocument>;
  }
}
