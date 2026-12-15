<?php

/**
 * NanoCM
 * Copyright (C) 2017 - 2018 André Gewert <agewert@ubergeek.de>
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 */

namespace Ubergeek\Feed;

/**
 * Implementiert einen FeedWriter, der eine Ausgabe nach Atom-Spezifikationen erzeugt
 *
 * @package Ubergeek\Feed
 * @author André Gewert <agewert@ubergeek.de>
 * @created 2018-11-09
 */
class AtomWriter implements FeedWriterInterface  {

    /**
     * Wandelt den übergebenen Feed mit Hilfe der SimpleXML-Funktionen in einen Atom-Feed um
     *
     * @param Feed $feed Der zu wandelnde Feed
     * @return string Das Ergebnis im Atom-XML-Format
     */
    public function writeFeed(Feed $feed): string {
        $xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"utf-8\" ?><feed xmlns=\"http://www.w3.org/2005/Atom\"></feed>");
        $this->addTextNode($xml, 'title', $feed->title);
        if (!empty($feed->subtitle)) {
            $this->addTextNode($xml, 'subtitle', $feed->subtitle);
        }
        $this->addTextNode($xml, 'id', $feed->id);
        if ($feed->updated instanceof \DateTime) {
            $xml->addChild('updated', $feed->updated->format('c'));
        } else {
            $xml->addChild('updated', date('c'));
        }

        // Autorendaten
        if ($feed->author != null) {
            $this->createPersonNode($xml, 'author', $feed->author);
        }

        // Weiterführende Links
        if (is_array($feed->links)) {
            foreach ($feed->links as $link) {
                $this->createLinkNode($xml, $link);
            }
        }

        // Eigentliche Feed-Inhalte
        if (is_array($feed->entries)) {
            foreach ($feed->entries as $entry) {
                $this->createEntryNode($xml, $entry);
            }
        }

        // Kategorien / Tags
        if (is_array($feed->categories)) {
            foreach ($feed->categories as $category) {
                $node = $xml->addChild('category');
                $node->addAttribute('term', $category);
            }
        }

        return $xml->asXML();
    }

    // <editor-fold desc="Internal methods">

    /**
     * Fügt einen Textknoten hinzu und kodiert dabei den Inhalt
     *
     * Im Gegensatz zu addAttribute() kodiert SimpleXMLElement::addChild() kaufmännische Und-Zeichen nicht selbstständig.
     *
     * @param \SimpleXMLElement $parentNode Übergeordneter Knoten
     * @param string $name Name des neuen Knotens
     * @param string|null $text Unkodierter Textinhalt
     * @return \SimpleXMLElement Der neue Knoten
     */
    private function addTextNode(\SimpleXMLElement $parentNode, string $name, ?string $text): \SimpleXMLElement {
        return $parentNode->addChild($name, htmlspecialchars((string)$text, ENT_NOQUOTES | ENT_XML1, 'UTF-8'));
    }

    private function createEntryNode(\SimpleXMLElement $parentNode, Entry $entry) {

        /* @var $entryNode \SimpleXMLElement */
        /* @var $node \SimpleXMLElement */
        $entryNode = $parentNode->addChild('entry');
        $this->addTextNode($entryNode, 'id', $entry->id);
        $this->addTextNode($entryNode, 'title', $entry->title);
        if ($entry->published instanceof \DateTime) {
            $entryNode->addChild('published', $entry->published->format('c'));
        }
        if ($entry->updated instanceof \DateTime) {
            $entryNode->addChild('updated', $entry->updated->format('c'));
        }

        // Summary
        if (!empty($entry->summary)) {
            $node = $this->addTextNode($entryNode, 'summary', $entry->summary);
            $node->addAttribute('type', $entry->contentType);
        }
        
        // Kategorien / Tags
        if (is_array($entry->categories)) {
            foreach ($entry->categories as $category) {
                $node = $entryNode->addChild('category');
                $node->addAttribute('term', $category);
            }
        }

        // Weiterführende Links
        if (is_array($entry->links)) {
            foreach ($entry->links as $link) {
                $this->createLinkNode($entryNode, $link);
            }
        }

        // Autorendaten
        if ($entry->author instanceof Person) {
            $this->createPersonNode($entryNode, 'author', $entry->author);
        }

        // Beitragende
        if (is_array($entry->contributors)) {
            foreach ($entry->contributors as $person) {
                $this->createPersonNode($entryNode, 'contributor', $person);
            }
        }

        if (!empty($entry->rights)) {
            $this->addTextNode($entryNode, 'rights', $entry->rights);
        }

        // Content
        $node = $this->addTextNode($entryNode, 'content', $entry->content);
        $node->addAttribute('type', $entry->contentType);
    }

    private function createLinkNode(\SimpleXMLElement $parentNode, Link $link) {
        /* @var $node \SimpleXMLElement */
        $node = $parentNode->addChild('link');
        $node->addAttribute('href', $link->href);
        if (!empty($link->relation)) {
            $node->addAttribute('rel', $link->relation);
        }
        if (!empty($link->hrefLang)) {
            $node->addAttribute('hreflang', $link->hrefLang);
        }
        if (!empty($link->title)) {
            $node->addAttribute('title', $link->title);
        }
        if (!empty($link->length)) {
            $node->addAttribute('length', $link->length);
        }
    }

    private function createPersonNode(\SimpleXMLElement $parentNode, string $name, Person $person) {
        /* @var $node \SimpleXMLElement */
        $node = $parentNode->addChild($name);
        $this->addTextNode($node, 'name', $person->name);
        if (!empty($person->email)) {
            $this->addTextNode($node, 'email', $person->email);
        }
        if (!empty($person->uri)) {
            $this->addTextNode($node, 'uri', $person->uri);
        }
    }

    // </editor-fold>
}