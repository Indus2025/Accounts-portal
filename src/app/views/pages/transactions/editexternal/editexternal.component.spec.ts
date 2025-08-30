import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EditexternalComponent } from './editexternal.component';

describe('EditexternalComponent', () => {
  let component: EditexternalComponent;
  let fixture: ComponentFixture<EditexternalComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ EditexternalComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(EditexternalComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
