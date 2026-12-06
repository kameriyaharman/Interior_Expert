import { useEffect } from 'react';
import { ScrollView } from 'react-native';
import { Chip, Label, Muted } from './ui';
import { useLoad } from '../lib/useLoad';

/** Horizontal chips to choose one of my running sites. */
export default function ProjectPicker({ value, onChange, label = 'Site' }) {
  const { data } = useLoad('my/projects');
  const list = (data?.projects || []).filter((p) => p.status !== 'completed');
  useEffect(() => {
    if (!value && list.length) onChange(list[0].id);
  }, [list.length]); // eslint-disable-line react-hooks/exhaustive-deps
  return (
    <>
      <Label>{label}</Label>
      {data && !list.length ? <Muted style={{ marginBottom: 10 }}>No sites assigned to you yet.</Muted> : null}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 8 }}>
        {list.map((p) => <Chip key={p.id} label={`${p.code} · ${p.customer_name || p.title}`} on={String(value) === String(p.id)} onPress={() => onChange(p.id)} />)}
      </ScrollView>
    </>
  );
}
