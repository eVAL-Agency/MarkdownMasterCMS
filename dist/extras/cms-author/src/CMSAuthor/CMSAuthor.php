<?php

namespace CMSAuthor;

use MarkdownMaster\File;
use MarkdownMaster\FileCollection;

class CMSAuthor {
	public static function GetAuthor(string $author): ?File {
		$collection = new FileCollection('authors');
		if (!$collection->type) {
			return null;
		}

		// results = collection.filterAttributeSearch({title: author, alias: author}, 'OR');
		foreach($collection->files as $file) {
			if ($file->getMeta('author') === $author || $file->getMeta('title') === $author) {
				return $file;
			}
		}

		return null;
	}
}
